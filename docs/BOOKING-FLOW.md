# Alur Booking End-to-End & Pembayaran (Xendit, Multi-Currency)

> Lampiran teknis dari [RENCANA-TEKNIS.md](./RENCANA-TEKNIS.md) dan [AVAILABILITY.md](./AVAILABILITY.md).
> Fokus dokumen ini: **seluruh perjalanan tamu dari cari kamar sampai check-out**, dan **bagaimana pembayaran Xendit ditangani untuk tamu domestik maupun mancanegara**.
> **Revisi 4 Juli 2026 (v2):** menambahkan §9 Harga Dinamis (diskon coret & harga musiman/hari libur) dan §10 Mekanisme Refund (sebelumnya ditunda sepenuhnya — sekarang mekanisme eksekusinya sudah didesain: otomatis untuk kartu, manual transfer untuk metode lain). Skema lengkap ada di [ERD.md](./ERD.md).
> Status: draft untuk disepakati.

---

## 1. Ringkasan

KOOKA menyasar tamu domestik **dan** mancanegara. Dokumen ini menjawab dua hal:

1. **End-to-end**: setiap langkah dari tamu membuka situs sampai booking selesai (dan kemungkinan dibatalkan), termasuk siapa yang melakukan apa (tamu, sistem, Xendit, admin).
2. **Pembayaran multi-currency**: apa yang benar-benar bisa dilakukan Xendit untuk merchant Indonesia per Juli 2026, dan bagaimana desain sistem menyesuaikan dengan **batasan regulasi**, bukan berasumsi semua mata uang bisa diproses bebas.

Poin terpenting yang perlu disepakati pemilik: **penagihan & settlement tetap dalam IDR** (ini bukan pilihan desain, tapi aturan Bank Indonesia untuk merchant berbadan hukum Indonesia). Yang bisa dan akan dibangun adalah **tampilan multi-currency yang akurat** dan **kanal bayar yang ramah tamu asing** (kartu internasional, QRIS cross-border). Detail di §5.

---

## 2. Alur End-to-End (Guest Journey)

```
Tamu                    Frontend (Laravel)         Server / Service Layer        Xendit                  Admin (Filament)
 |                            |                            |                        |                          |
 |--Browse katalog----------->|                            |                        |                          |
 |--Tambah ke cart----------->|                            |                        |                          |
 |--Isi data tamu------------>|                            |                        |                          |
 |--Review & Setuju S&K------>|--Submit booking----------->|                        |                          |
 |                            |                            |--Cek availability----->|                          |
 |                            |                            |--Lock+decrement stok-->|  (DB transaksi, §4       |
 |                            |                            |                        |   AVAILABILITY.md)      |
 |                            |                            |--Buat booking (hold)-->|                          |
 |                            |                            |--Create Invoice------->|                          |
 |                            |<--URL invoice Xendit-------|<-----------------------|                          |
 |<--Redirect ke Xendit-------|                            |                        |                          |
 |--Pilih metode & bayar---------------------------------->|                        |                          |
 |                            |                            |<--Webhook invoice.paid-|                          |
 |                            |                            |--Verifikasi token----->|                          |
 |                            |                            |--Update status paid    |                          |
 |                            |                            |--Kirim email/WA------->|                          |
 |<-----------------------------------------Redirect success page------------------|                          |
 |<--Email/WA konfirmasi + kode booking--------------------|                        |                          |
 |                            |                            |                        |                          |
 |--Kelola Pesanan (kode+email)-->|                        |                        |                          |
 |--Request pembatalan (opsional)>|--Notify admin---------------------------------->|--Review & putuskan----->|
 |                            |                            |                        |                          |--Approve/tolak--------->|
 |<--Notifikasi hasil-----------------------------------------------------------------------------------------|
```

### 2.1 Tahapan detail

| # | Tahap | Aktor | Catatan |
|---|---|---|---|
| 1 | Jelajah katalog (kamar, layanan, tur) | Tamu | Harga tampil dalam IDR + estimasi mata uang pilihan tamu (§5.2) |
| 2 | Tambah item ke cart (multi-item: kamar + tur) | Tamu | Cart hanya di sisi klien, belum mengunci stok |
| 3 | Isi data tamu (nama, email, telepon, negara asal, catatan) | Tamu | **Negara asal** dipakai untuk menyarankan metode bayar relevan (§5.4) |
| 4 | Review ringkasan + pajak 11% + setujui S&K | Tamu | Tampilkan juga estimasi total dalam mata uang pilihan tamu |
| 5 | Submit → cek & kunci availability, buat `booking` **status `hold`** | Server | Transaksi atomik lintas semua item, lihat AVAILABILITY.md §8 |
| 6 | Buat **Xendit Invoice** dalam IDR, `expires` selaras masa `hold` | Server | Detail payload §4.2 |
| 7 | Redirect tamu ke halaman bayar Xendit | Frontend | Tamu pilih QRIS/VA/e-wallet/kartu |
| 8 | Tamu membayar | Tamu + Xendit | Sumber kebenaran status tetap webhook, bukan redirect |
| 9 | Webhook `invoice.paid` diterima & diverifikasi | Server | Idempoten via `xendit_events.event_id` unik |
| 10 | Status booking `hold` → `paid`/`confirmed`; stok tetap terpakai | Server | |
| 11 | Kirim konfirmasi (email + WA) berisi kode booking | Server (queue) | |
| 12 | Tamu bisa cek/kelola booking via kode+email | Tamu | Halaman `manage.html` versi backend |
| 13 | (Opsional) Tamu **request** pembatalan | Tamu → Admin | Bukan instan — lihat kooka-refund-deferred; admin yang memutuskan |
| 14 | Check-in / check-out dicatat admin | Admin | Update status, opsional assign unit fisik (AVAILABILITY.md §2.1) |

---

## 3. State Machine Booking

```
        buat hold                 webhook invoice.paid
[cart] ───────────► [hold] ───────────────────────────► [paid / confirmed] ───► [checked_in] ───► [checked_out]
                       │  ▲                                     │
     kedaluwarsa/       │  │ (retry pembayaran masih              │ request pembatalan
     batal sebelum bayar│  │  dalam window sebelum expired)       │ (approval admin — lihat §10)
                       ▼  │                                     ▼
                   [expired]                              [cancel_requested] ──► [cancelled] ──► [refunded]/[partially_refunded]
                                                                                    (approve memicu refund otomatis, §10)
```

Status yang **hanya boleh diubah oleh server berdasarkan webhook/keputusan admin**, tidak pernah oleh input tamu langsung: `paid`, `confirmed`, `cancelled`, `refunded`, `partially_refunded`. Tamu hanya bisa memicu *permintaan* (`cancel_requested`) — **persetujuan tetap wewenang admin** (lihat §10 untuk mekanisme refund yang mengikuti; kebijakan angka refund seperti persentase & jendela waktu masih menunggu keputusan pemilik, lihat memori `kooka-refund-deferred`).

---

## 4. Integrasi Xendit

### 4.1 Produk yang dipakai

**Invoices API** (halaman bayar ter-hosted Xendit) — direkomendasikan untuk tahap awal:
- Satu API call → dapat URL, redirect tamu ke sana. Xendit yang menangani UI pemilihan metode bayar (QRIS, VA, e-wallet, kartu), tampilan mobile-friendly, dan retry.
- Cocok dengan prototipe saat ini yang sudah mensimulasikan alur ini.
- Alternatif lanjutan: **Payment Sessions / Payments API v3** bila nanti ingin membangun UI checkout custom sendiri (tidak redirect keluar situs) — bisa dipertimbangkan di fase berikutnya, bukan sekarang.

### 4.2 Membuat Invoice (contoh payload konsep)

```json
{
  "external_id": "KOOKA-2026-000123",
  "amount": 2450000,
  "currency": "IDR",
  "payer_email": "guest@example.com",
  "description": "Booking KOOKA Residence - One Bed Villa 2 malam + Tur Surabaya",
  "invoice_duration": 1800,
  "payment_methods": ["QRIS", "BCA", "BNI", "BRI", "MANDIRI", "OVO", "DANA", "LINKAJA", "SHOPEEPAY", "CREDIT_CARD"],
  "success_redirect_url": "https://kookaresidencesurabaya.com/booking/success?code=KOOKA-2026-000123",
  "failure_redirect_url": "https://kookaresidencesurabaya.com/booking/failed?code=KOOKA-2026-000123"
}
```

Poin penting:
- `amount` & `currency` **selalu IDR** — ini adalah tagihan resmi (lihat §5.1 kenapa).
- `invoice_duration` (detik) disamakan dengan masa `hold` inventaris (15–30 menit, sesuai AVAILABILITY.md §6) — supaya invoice kedaluwarsa tepat saat stok dilepas kembali.
- `external_id` = kode booking, dipakai untuk mencocokkan webhook ke `booking`.
- Simpan `xendit_invoice_id` yang dikembalikan Xendit ke tabel `bookings`.

### 4.3 Webhook

- Endpoint: `POST /api/webhooks/xendit` (thin route, lihat RENCANA-TEKNIS.md §3.2).
- **Verifikasi header `x-callback-token`** terhadap token webhook yang dikonfigurasi di dashboard Xendit — tolak request tanpa token valid.
- **Idempotensi**: simpan `event_id`/`id` event ke tabel `xendit_events` dengan constraint unique; jika event sudah pernah diproses, abaikan (jangan proses status dua kali).
- Event yang relevan: `invoice.paid` (→ `hold`→`paid`), `invoice.expired` (→ pastikan job expiry juga menangani ini sebagai jaring pengaman ganda).
- Semua perubahan status + pelepasan/penguncian stok terjadi **dalam satu transaksi DB**.
- **Prinsip wajib (diulang dari RENCANA-TEKNIS.md §5)**: redirect URL di browser tamu **tidak pernah** jadi sumber kebenaran status bayar — hanya UX ("pembayaran sedang diproses, cek email"). Status resmi hanya berubah lewat webhook.

### 4.4 Keamanan & keandalan

- Endpoint webhook via HTTPS saja.
- Log payload mentah (untuk audit & debug) terpisah dari data yang diproses.
- Jika pemrosesan webhook gagal (mis. DB down sesaat), **jangan** balas 200 — biarkan Xendit retry otomatis (Xendit retry beberapa kali dengan backoff untuk respons non-2xx).
- Notifikasi email/WA dikirim lewat queue supaya kegagalan provider WA/email tidak menggagalkan pemrosesan webhook itu sendiri.

---

## 5. Multi-Currency: Realita Xendit & Desain Sistem

Bagian ini berdasarkan dokumentasi resmi Xendit per Juli 2026 (lihat Sumber di akhir dokumen). **Penting dibaca pemilik sebelum menetapkan ekspektasi ke tamu.**

### 5.1 Batasan regulasi (mengapa settlement tetap IDR)

Untuk merchant berbadan hukum Indonesia, **Bank Indonesia mewajibkan settlement transaksi kartu dalam IDR**. Xendit secara eksplisit menyatakan: *"Xendit is only able to settle a cards transaction in IDR as per Bank Indonesia's regulation."* Ini berlaku untuk semua metode bayar lokal (QRIS, Virtual Account, e-wallet) juga — semuanya adalah rel pembayaran domestik berdenominasi IDR.

**Konsekuensi:** apa pun UI yang dibangun, **uang yang benar-benar masuk ke rekening KOOKA selalu dalam IDR**. Tidak ada cara sah untuk "menerima pembayaran dalam USD" secara langsung sebagai merchant Indonesia saat ini.

### 5.2 Yang *bisa* dilakukan — tampilan multi-currency (estimasi)

- Prototipe saat ini (`js/currency.js`) sudah menghitung estimasi IDR→USD/SGD/AUD dengan kurs live + markup 3% — pendekatan ini **tetap valid** dan jadi dasar desain produksi.
- Xendit sendiri punya pengaturan **"Display Currency"** di halaman checkout Invoice/Payment Link: tamu bisa melihat estimasi nominal dalam mata uang pilihan, tapi Xendit menegaskan: *"this setting is only for displaying the estimated currency rate, the initial charge will still settle based on your local currency."*
- **Keputusan desain:** simpan snapshot `display_currency` + `display_rate` + `display_total` di `booking_items`/`bookings` saat tamu checkout, supaya nominal yang tampil di invoice/email **konsisten** dengan yang dilihat tamu saat itu (bukan dihitung ulang dengan kurs yang sudah berubah).

### 5.3 Kartu asing (foreign card acceptance)

- Xendit **bisa** memproses kartu Visa/Mastercard/JCB/Amex terbitan luar negeri. Charge & settlement tetap IDR di sisi KOOKA; **bank penerbit kartu tamu** yang melakukan konversi ke mata uang asal tamu dan menentukan nominal di statement mereka (di luar kendali/tanggung jawab KOOKA).
- Penerimaan kartu asing **tunduk pada asesmen kelayakan** dari Xendit & partner-nya — perlu dikonfirmasi saat aktivasi akun produksi.
- Ini jadi **kanal utama** untuk tamu mancanegara yang tidak punya akses ke e-wallet/bank lokal Indonesia.

### 5.4 QRIS Cross-border — kanal yang relevan & sudah aktif

Bank Indonesia sudah menyambungkan QRIS dengan sistem QR beberapa negara tetangga: **Singapura** (NETS/PayNow), **Malaysia** (DuitNow), **Thailand** (PromptPay), serta Jepang, Korea Selatan, Tiongkok, dan India. Artinya **turis dari negara-negara ini bisa scan QRIS KOOKA memakai aplikasi e-wallet/bank negara asal mereka** — dana tetap masuk ke KOOKA dalam IDR, konversi kurs terjadi di sisi aplikasi tamu.

**Ini kanal paling praktis untuk tamu ASEAN/Asia Timur** — tidak perlu kartu, tidak perlu tukar uang tunai. **Perlu dikonfirmasi ke Xendit** apakah fitur QRIS cross-border sudah aktif secara default di akun merchant KOOKA atau perlu pengaktifan terpisah.

### 5.5 Card Multi-Currency Processing — belum bisa dipakai, tapi dipantau

Xendit baru merilis fitur **"Card multi-currency processing"** (Mei–Juni 2026): tamu benar-benar di-charge dalam mata uangnya sendiri (mis. persis EUR/USD), sementara merchant tetap settle dalam satu mata uang pilihan — jadi terlihat seperti "terima pembayaran multi-currency sungguhan". **Namun rollout saat ini baru mencakup: Hong Kong, Singapura, Thailand, Malaysia, Filipina — Indonesia belum termasuk.**

**Keputusan:** jangan dibangun sekarang. Catat sebagai item untuk ditinjau ulang setiap beberapa bulan — cek halaman [Card multi-currency processing](https://docs.xendit.co/docs/card-multi-currency-processing) untuk melihat apakah Indonesia sudah masuk daftar. Jika sudah, ini akan jadi upgrade signifikan untuk pengalaman tamu asing.

### 5.6 Ringkasan matriks kanal bayar vs asal tamu

| Kanal | Tamu domestik | Tamu ASEAN/Asia Timur (SG/MY/TH/JP/KR/CN/IN) | Tamu lain (EU/AU/US, dll) |
|---|---|---|---|
| QRIS (domestik) | ✅ | ✅ *(cross-border, perlu konfirmasi aktivasi)* | ❌ |
| Virtual Account bank ID | ✅ | ❌ (kecuali sudah punya rekening ID) | ❌ |
| E-wallet ID (OVO/DANA/dll) | ✅ | ❌ | ❌ |
| Kartu kredit/debit internasional | ✅ | ✅ | ✅ (charge & settle IDR, FX di sisi bank tamu) |

**Implikasi UI:** field "negara asal" pada form data tamu (§2.1 langkah 3) dipakai untuk **menyorot** metode yang relevan (mis. tampilkan QRIS lebih menonjol untuk tamu Singapura/Malaysia, kartu untuk tamu lain) — bukan membatasi pilihan, karena Xendit Invoice tetap menampilkan semua metode aktif.

### 5.7 Keputusan final bagian ini

1. **Source of truth harga & tagihan resmi: IDR**, permanen (constraint regulasi).
2. **Tampilan multi-currency** dipertahankan & disempurnakan (snapshot rate saat checkout), termasuk opsi *Display Currency* bawaan Xendit di halaman invoice.
3. **Kartu internasional + QRIS cross-border** adalah dua kanal nyata untuk tamu asing — keduanya perlu **dikonfirmasi & diaktifkan** saat setup akun Xendit produksi (asesmen kartu asing, aktivasi QRIS cross-border).
4. **Card multi-currency processing** Xendit dicatat sebagai *watch item*, bukan dibangun sekarang — Indonesia belum ada di rollout per Juli 2026.
5. Ini **menegaskan ulang** (bukan mengubah) keputusan "Option 2 — display-only conversion, final charge IDR" yang sudah disepakati sebelumnya di [[kooka-project]]; sekarang dengan alasan yang lebih kuat (regulasi BI, bukan sekadar simplisitas teknis) plus dua kanal konkret (kartu asing, QRIS cross-border) untuk melayani tamu mancanegara secara nyata.

---

## 6. Perluasan Skema Database (spesifik pembayaran)

Melengkapi skema inti di RENCANA-TEKNIS.md §4:

| Tabel/Kolom baru | Keterangan |
|---|---|
| `xendit_events` (id, event_id **unique**, type, payload_json, processed_at) | Idempotensi webhook |
| `bookings.display_currency` | Mata uang yang dilihat tamu saat checkout (USD/SGD/AUD/IDR) |
| `bookings.display_rate` | Kurs yang dipakai saat itu (snapshot, bukan live saat dilihat ulang) |
| `bookings.display_total` | Total estimasi dalam `display_currency`, hanya informatif |
| `bookings.guest_country` | Negara asal tamu — dipakai untuk penyorotan metode bayar (§5.6) |
| `bookings.xendit_invoice_id`, `bookings.invoice_expires_at` | Sudah ada di rencana inti, ditegaskan di sini karena krusial untuk sinkronisasi dengan `hold` |

---

## 7. Notifikasi (isi pesan)

Email & WhatsApp konfirmasi memuat:
- Kode booking (untuk Kelola Pesanan).
- Ringkasan item (kamar/layanan/tur, tanggal/jam, jumlah unit).
- **Total resmi dalam IDR** + baris kecil "≈ [display_total] [display_currency] (estimasi saat checkout, kurs dapat berubah)".
- Instruksi check-in (jam, kontak WA +62 838-3145-5142, lokasi).
- Link halaman Kelola Pesanan.

---

## 8. Edge Cases (spesifik pembayaran, melengkapi AVAILABILITY.md §9)

| Kasus | Penanganan |
|---|---|
| Invoice kedaluwarsa sebelum tamu bayar | Job expiry (AVAILABILITY.md §6) melepas stok; status → `expired`; tamu harus booking ulang |
| Webhook `paid` datang **setelah** hold sudah expired (race jarang) | Cek ulang ketersediaan: jika masih ada stok → re-hold & set `paid`; jika penuh → admin membuat `cancellation_requests` manual atas nama tamu lalu approve, memicu alur refund normal (§10) — **jangan bikin jalur refund otomatis khusus di luar mekanisme resmi** |
| Webhook dikirim dua kali | Diabaikan via `xendit_events.event_id` unique |
| Kurs live gagal diambil saat tampilkan estimasi | Fallback ke cache terakhir (sudah ada di `js/currency.js`); jika cache juga tidak ada, sembunyikan estimasi & tampilkan IDR saja |
| Tamu bayar kartu asing, bank penerbit tolak (limit FX, fraud check) | Xendit invoice tetap `pending`/`expired` seperti biasa; tamu diarahkan coba metode lain |
| Tamu dari negara tanpa akses QRIS cross-border & tanpa kartu internasional | Sarankan transfer manual via WA admin sebagai jalan terakhir (di luar sistem otomatis, dicatat manual oleh admin) |

---

## 9. Harga Dinamis: Diskon Coret & Harga Musiman/Hari Libur

Sumber kebenaran skema: `price_overrides` (ERD.md §2). Bagian ini menjelaskan bagaimana harga dinamis memengaruhi kalkulasi & tampilan di alur booking.

### 9.1 Kapan harga override berlaku

Saat tamu melihat katalog (§2.1 langkah 1) atau melakukan cek availability (API-CONTRACT.md §2), server mengecek apakah ada `price_overrides` aktif untuk item & tanggal terkait:
- **Ada satu override aktif** → tampilkan harga override; kalau `show_strikethrough = true`, tampilkan juga harga dasar dicoret di atasnya.
- **Tidak ada** → tampilkan `price_idr` dasar seperti biasa.
- **Ada lebih dari satu tumpang tindih** (jarang) → pakai yang `priority` tertinggi (ERD.md §2).

### 9.2 Perhitungan untuk booking multi-malam

Karena override bisa hanya berlaku sebagian dari masa inap (mis. 3 malam, hanya 1 malam kena harga libur), **harga dihitung per malam**, dijumlahkan jadi `booking_items.subtotal_idr`. Rincian per malam disimpan di `schedule_json.nightly_breakdown` (ERD.md §4) supaya invoice/email bisa menampilkan rincian, bukan cuma total buram — penting untuk kepercayaan tamu ("kenapa totalnya segini?").

### 9.3 Snapshot harga tetap berlaku

Sama seperti prinsip harga biasa (ERD.md §11 prinsip #1): harga efektif (dasar atau override) **disalin ke `booking_items.price_idr` saat booking dibuat**. Kalau admin mengubah/menghapus override setelahnya, booking yang sudah ada tidak terpengaruh.

### 9.4 Sumber tanggal hari libur

Tanggal merah/hari libur nasional **diinput manual oleh admin** per kejadian (bukan integrasi kalender otomatis) — sebagian hari libur Indonesia mengikuti kalender Hijriah yang bergeser tiap tahun, jadi input manual lebih aman untuk skala guesthouse kecil daripada bergantung API eksternal yang bisa salah/telat update.

---

## 10. Mekanisme Refund (Auto Kartu / Manual Transfer)

> **Yang berubah dari revisi sebelumnya:** refund sebelumnya ditunda **sepenuhnya**. Sekarang **mekanisme eksekusinya** sudah didesain berdasarkan arahan pemilik — yang masih ditunda hanyalah **kebijakan angka** (persentase refund, jendela waktu H-). Skema lengkap: `refunds` di ERD.md §4.

### 10.1 Prinsip

1. **Pembatalan tetap butuh persetujuan admin** — tamu hanya mengajukan `cancellation_requests` (§2.1 langkah 13), tidak ada pembatalan otomatis/instan.
2. **Metode refund mengikuti metode bayar asal** (`bookings.payment_method`), bukan pilihan admin:
   - **Kartu kredit/debit** → `refunds.method = auto_card` → sistem memanggil **Xendit Refund API** secara otomatis, tanpa transfer manual.
   - **QRIS / Virtual Account / e-wallet** → `refunds.method = manual_transfer` → admin melakukan transfer manual di luar sistem, lalu mencatat bukti transfer di panel (ADMIN-PANEL.md §3.3).
3. **Claude/sistem tidak pernah mengeksekusi transfer uang** — untuk jalur manual, transfer selalu dilakukan admin sendiri lewat aplikasi bank/e-wallet mereka; sistem hanya mencatat.

### 10.2 Alur

```
Tamu ajukan cancel-request ──► Admin review ──► Setuju? ──Ya──► booking.status = cancelled
                                                    │              + lepas inventaris (AVAILABILITY.md §7)
                                                    │              + buat baris `refunds`
                                                    │                    │
                                                    │         payment_method = kartu?
                                                    │            /              \
                                                    │          Ya                Tidak
                                                    │           │                  │
                                                    │    Xendit Refund API   admin transfer manual
                                                    │    (otomatis)          + upload bukti di panel
                                                    │           │                  │
                                                    │      status: completed/failed   status: completed
                                                    │                    │                  │
                                                    │                    └──────┬───────────┘
                                                    │                           ▼
                                                    │              booking.status = refunded/partially_refunded
                                                    └──Tidak──► booking kembali seperti semula, tamu dinotifikasi
```

### 10.3 Kenapa dibedakan per metode bayar

Ini bukan pilihan desain sembarangan — **VA dan QRIS secara teknis tidak selalu mendukung refund otomatis ke rekening asal via API** (berbeda dari kartu yang punya jalur refund API standar di Xendit), sehingga transfer manual adalah satu-satunya cara yang realistis untuk metode-metode ini. Kartu punya jalur API resmi yang bisa diandalkan otomatis.

### 10.4 Yang masih di luar cakupan desain ini

- **Besaran refund** (100%? berkurang biaya admin/MDR? bertahap sesuai H- ke check-in?) — kebijakan bisnis, belum diputuskan pemilik (memori `kooka-refund-deferred`). Field `refunds.amount_idr` diisi manual oleh admin mengikuti kebijakan yang berlaku nanti; sementara bisa default ke total penuh.
- **Biaya gateway (MDR) saat refund** — apakah KOOKA atau tamu yang menanggung fee yang sudah terpotong Xendit saat pembayaran awal — juga bagian dari kebijakan yang sama, belum diputuskan.

---

## 11. Yang Masih Perlu Keputusan Pemilik

1. Aktivasi **kartu asing** & **QRIS cross-border** saat setup akun Xendit produksi — perlu dikonfirmasi ke tim Xendit (account manager) apakah otomatis aktif atau butuh pengajuan.
2. Daftar mata uang tampilan (`display_currency`) yang didukung — saat ini IDR/USD/SGD/AUD (dari prototipe); perlu ditambah? (mis. EUR, JPY, MYR mengingat QRIS cross-border mencakup Malaysia/Jepang).
3. **Angka kebijakan refund** (persentase, jendela waktu H-, siapa menanggung biaya gateway) — mekanisme eksekusi sudah didesain (§10), tinggal angka kebijakannya (memori `kooka-refund-deferred`).
4. Apakah field "negara asal tamu" wajib diisi di form booking (untuk keperluan §5.6 dan pelaporan).

---

## Sumber

- [Currencies — Xendit Docs](https://docs.xendit.co/docs/currencies)
- [Can Xendit help me accept payments in USD, or other currencies? — Xendit Help Center](https://help.xendit.co/hc/en-us/articles/360035083551-Can-Xendit-help-me-accept-payments-in-USD-or-other-currencies)
- [Can I change the currency displayed in my checkout page? — Xendit Help Center](https://help.xendit.co/hc/en-us/articles/33555878959257-Can-I-change-the-currency-displayed-in-my-checkout-page)
- [Card multi-currency processing — Xendit Docs](https://docs.xendit.co/docs/card-multi-currency-processing)
- [Cross-border payment gateway: SEA local QR methods — Xendit Blog](https://www.xendit.co/en-sg/blog/cross-border-payment-gateway-sea-local-qr-methods/)
- [QRIS Cross-border — qrisantarnegara.com](https://qrisantarnegara.com/en/)

*Catatan: dokumen ini fokus pada alur & keputusan pembayaran. Detail kontrak API lengkap (semua field request/response Xendit) dibahas saat implementasi, mengacu ke `docs.xendit.co/apidocs` versi terkini.*
