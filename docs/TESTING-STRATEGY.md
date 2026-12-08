# Strategi Testing — KOOKA Residence Surabaya

> Disusun **sebelum/bersamaan** dengan coding, bukan ditambal belakangan. Fokus utama: dua area paling rawan bug produksi tapi paling gampang lolos code review — **race condition booking** dan **idempotensi webhook Xendit**.
> Status: draft untuk disepakati. Tanggal: 4 Juli 2026.
> Rujukan skema/alur: [AVAILABILITY.md](./AVAILABILITY.md) §5–§9, [BOOKING-FLOW.md](./BOOKING-FLOW.md), [ERD.md](./ERD.md), [API-CONTRACT.md](./API-CONTRACT.md).

---

## 1. Filosofi

Tiga lapis piramida test standar (unit → feature → e2e), tapi bobotnya **tidak merata**. Untuk KOOKA, dua kelas bug ini jauh lebih mahal daripada bug UI biasa karena efeknya finansial dan sulit direproduksi manual:

1. **Race condition** pada allotment (dua tamu merebut slot terakhir bersamaan) — kalau lolos ke produksi, hasilnya *overbooking* nyata: dua kamar terjual untuk satu unit, tamu datang, tidak ada kamar. Bug ini nyaris tidak pernah muncul di testing manual biasa (developer testing sendirian, request selalu berurutan) — hanya muncul saat trafik nyata bersamaan.
2. **Idempotensi webhook** (Xendit mengirim ulang event yang sama — ini perilaku normal Xendit saat retry, bukan edge case langka) — kalau lolos, bisa terjadi double-processing: stok didekremen dua kali, notifikasi terkirim dua kali, atau status booking berubah tidak konsisten.

Keduanya butuh **teknik testing khusus** (simulasi konkurensi, replay payload) yang tidak otomatis didapat dari test suite standar `php artisan test`. Karena itu didokumentasikan terpisah di sini, bukan sekadar poin dalam checklist.

**Prinsip umum lain:**
- Test tidak pernah memanggil API eksternal sungguhan (Xendit, provider email/WA, API kurs) — semua di-*mock*/*fake*.
- Test database terisolasi dari database development/produksi (database `kooka_testing` terpisah, atau in-memory bila cocok).
- Test yang butuh waktu (hold expiry, cleaning job terjadwal) memakai *time travel* (`Carbon::setTestNow()`), bukan `sleep()` beneran.

---

## 2. Tooling

| Kebutuhan | Pilihan | Alasan |
|---|---|---|
| Unit & feature test | **Pest** (di atas PHPUnit) | Sintaks ringkas, default modern untuk instalasi Laravel baru; PHPUnit murni tetap kompatibel bila tim lebih familiar dengannya — lihat §9 poin 1 |
| Reset state antar test | `RefreshDatabase` (migrate sekali + wrap tiap test dalam transaksi rollback) | Cepat, tapi **tidak dipakai** untuk test konkurensi (§4) karena test itu butuh transaksi paralel sungguhan — lihat catatan di §4.1 |
| Factory data | Laravel Model Factory per entity (`RoomFactory`, `BookingFactory`, dst) | Data test konsisten & mudah dibuat ulang, selaras dengan skema di ERD.md |
| Mock API eksternal | `Http::fake()` (Xendit API call keluar), interface + fake implementation untuk provider WA/email | Tidak pernah menyentuh sandbox/produksi Xendit asli dari test suite |
| Simulasi konkurensi | Proses PHP paralel (`pcntl_fork` atau beberapa koneksi DB eksplisit dalam satu test) — detail §4.1 | `RefreshDatabase` membungkus test dalam satu transaksi sehingga tidak bisa mensimulasikan dua transaksi *benar-benar* konkuren; butuh koneksi/proses terpisah |
| Load/stress test race condition | **k6** atau **Artillery**, dijalankan manual terhadap environment staging | Test otomatis (§4.1) memverifikasi *logika*-nya benar; load test memverifikasi itu juga tahan di bawah trafik nyata — beda tujuan, beda tahap (lihat §8) |
| Browser/e2e | **Laravel Dusk** — opsional, lihat §9 poin 3 | Menguji alur booking end-to-end di browser sungguhan, tapi mahal untuk dipelihara di tim kecil |

---

## 3. Lapisan Test per Jenis

### 3.1 Unit test (Service layer murni, tanpa HTTP/DB kalau bisa)
- Kalkulasi harga: subtotal + pajak 11% + diskon/`price_overrides` per malam (termasuk booking multi-malam yang melintasi periode promo — BOOKING-FLOW.md §9).
- Generator kode booking: format `KOOKA-{YYMMDD}-{5 acak}`, exclude karakter ambigu (`0/O/1/I/L`), retry maksimal 5x saat collision (ERD.md §4.1).
- Util currency (`js/currency.js` versi backend): markup 3%, fallback saat API kurs gagal/timeout.
- Kalkulasi status `refunds.amount_idr` default (mengacu kebijakan yang berlaku — lihat §7 di TESTING ini soal apa yang belum bisa ditest sampai kebijakan final).

### 3.2 Feature test (HTTP request penuh ke endpoint, DB sungguhan/transaksi)
Menguji tiap endpoint di [API-CONTRACT.md](./API-CONTRACT.md) sesuai kontrak: request/response shape, status code, validasi input.
- `POST /api/v1/availability/check` — tersedia/tidak tersedia, termasuk kasus tanggal yang di-`blocks` admin.
- `POST /api/v1/bookings` — sukses membuat `hold`; gagal (409) saat salah satu item di keranjang penuh → **seluruh** transaksi rollback, bukan sebagian (AVAILABILITY.md §8).
- `GET /api/v1/bookings/lookup` — hanya cocok jika kode **dan** email cocok; tidak bocor lewat kode saja atau email saja.
- `POST /api/v1/bookings/{code}/cancel-request` — status yang benar (lihat catatan open question di §7).
- `POST /api/webhooks/xendit` — lihat §5 (dibahas terpisah, lebih detail).

### 3.3 Browser/e2e (opsional, lihat §9)
Alur penuh dari sudut pandang tamu sungguhan di browser: pilih kamar → tambah tur ke keranjang → checkout → (Xendit disimulasikan) → email konfirmasi → cek status via Kelola Pesanan.

---

## 4. Fokus Utama #1: Concurrency / Race Condition Booking

### 4.1 Kenapa `RefreshDatabase` biasa tidak cukup

Test Laravel standar membungkus tiap test dalam satu transaksi DB dan me-rollback di akhir — ini bagus untuk isolasi antar-test, tapi berarti **hanya ada satu koneksi/transaksi** yang aktif. Race condition sungguhan butuh **dua transaksi berbeda yang benar-benar berjalan bersamaan** (atau ber-interleave), supaya guarded UPDATE (AVAILABILITY.md §5.1) atau `lockForUpdate` (§5.2) benar-benar diuji melakukan tugasnya — menahan satu transaksi sampai yang lain selesai, bukan cuma dijalankan berurutan tanpa konflik.

Dua pendekatan konkret:

**A. Multi-proses paralel (disarankan untuk test otomatis di CI)**
```
1. Siapkan data: 1 sisa unit tersedia untuk tipe kamar X pada tanggal Y.
2. Spawn 2 proses PHP terpisah (mis. pakai `pcntl_fork`, atau panggil endpoint booking
   lewat 2 HTTP client paralel dengan Guzzle async / `Http::pool()`) yang SAMA-SAMA
   menembak POST /api/v1/bookings untuk slot yang sama, ditembak sedekat mungkin.
3. Assert: TEPAT SATU yang sukses (201 + booking dibuat, stok ter-decrement 1x),
   SATU lagi gagal bersih (409, TIDAK ada booking setengah-jadi, TIDAK ada
   decrement dobel).
4. Assert row `stay_inventory.units_booked` akhir = nilai awal + 1 (bukan +2).
```

**B. Interleaving manual via 2 koneksi DB eksplisit dalam satu test**
```php
// Buka 2 koneksi terpisah secara sengaja, bukan lewat RefreshDatabase.
$conn1 = DB::connection('testing_conn_a');
$conn2 = DB::connection('testing_conn_b');

$conn1->beginTransaction();
$conn1->table('stay_inventory')->where(...)->lockForUpdate()->get(); // ambil lock

// Jalankan conn2 di goroutine/proses terpisah -> harus BLOCKED, bukan lolos.
// Verifikasi dengan timeout: conn2 baru lanjut setelah conn1 commit/rollback.

$conn1->commit();
// baru sekarang conn2 boleh lanjut dan lihat data terbaru
```
Pendekatan B lebih presisi untuk membuktikan *locking benar-benar terjadi* (bukan cuma "kebetulan tidak konflik"), tapi lebih rumit ditulis. **Rekomendasi**: pakai A untuk regression test rutin di CI (murah, jalan tiap PR), pakai B sebagai test tambahan khusus di service layer availability saat pertama kali diimplementasikan (sekali pastikan mekanismenya benar, tidak perlu diulang tiap PR).

### 4.2 Skenario wajib diuji

| # | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | 1 unit tersisa, 2 booking request paralel untuk tanggal sama | Hanya 1 sukses; yang lain 409, tanpa booking setengah jadi |
| 2 | Keranjang multi-item (kamar + tur), salah satu item di keranjang kehabisan slot di tengah proses | **Seluruh** booking gagal (rollback total) — tidak ada booking dengan sebagian item saja (AVAILABILITY.md §8) |
| 3 | Booking multi-malam (3 malam), malam ke-2 penuh tapi malam ke-1 & ke-3 masih ada | Booking gagal total (guarded UPDATE mensyaratkan SEMUA baris affected = jumlah malam) |
| 4 | Hold yang lewat `expires_at` tanpa dibayar | Job terjadwal mengubah `hold`→`expired` DAN mengembalikan stok (`units_booked -= n`); test pakai `Carbon::setTestNow()` untuk lompat waktu, bukan `sleep()` |
| 5 | Webhook "lunas" datang **setelah** hold sudah expired dan slotnya sudah direbut booking lain | Kasus edge — lihat BOOKING-FLOW.md untuk keputusan re-hold vs flag manual; test memverifikasi perilaku yang didokumentasikan sudah konsisten diimplementasikan, apa pun keputusannya |
| 6 | Dua booking berbeda untuk tanggal **tidak overlap** (checkout tamu A = checkin tamu B, hari turnover) | Keduanya sukses — interval half-open `[checkin, checkout)` tidak boleh salah anggap bentrok (AVAILABILITY.md §2.2) |
| 7 | Blokir admin (`blocks`) aktif menimpa tanggal yang direquest | Booking ditolak meski `stay_inventory` masih ada sisa unit |
| 8 | Urutan akuisisi lock konsisten saat multi-item (hindari deadlock) | Test dengan 2 booking yang masing-masing memesan 2 tipe kamar berbeda dalam urutan terbalik → tidak boleh deadlock/timeout |

### 4.3 Load test (manual, bukan bagian test suite otomatis)

Test otomatis di atas membuktikan *logikanya benar secara deterministik* (2 request, hasil terprediksi). Untuk memastikan itu juga tahan di bawah trafik nyata (puluhan/ratusan request bersamaan, bukan cuma 2), jalankan **k6 atau Artillery** terhadap environment **staging** (bukan produksi) menjelang go-live dan sebelum event dengan lonjakan trafik diperkirakan (mis. promo libur panjang). Ini aktivitas manual periodik, bukan bagian CI otomatis — lihat §8.

---

## 5. Fokus Utama #2: Idempotensi Webhook Xendit

### 5.1 Kenapa ini kritis

Xendit **akan** mengirim ulang webhook yang sama jika tidak menerima respons 2xx tepat waktu, atau dalam kondisi jaringan tertentu — ini bukan skenario langka, ini perilaku standar payment gateway manapun. Kalau handler webhook tidak idempoten, event yang sama diproses ulang akan: mendekremen stok dua kali (padahal harusnya tetap terpakai sejak hold), mengirim email/WA konfirmasi dua kali, atau memicu side-effect finansial ganda.

Mekanisme yang harus diuji: tabel `xendit_events` menyimpan `event_id` dengan **unique constraint** — event kedua dengan `event_id` sama harus terdeteksi sebagai duplikat dan tidak memicu efek samping apa pun selain mencatatnya.

### 5.2 Skenario wajib diuji

| # | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Kirim payload `invoice.paid` sekali | `bookings.status` `hold`→`paid`, `xendit_invoice_id`+`paid_at` terisi, email/WA notifikasi terkirim (assert via fake notifikasi), respons 200 |
| 2 | Kirim payload `invoice.paid` **yang sama persis** (event_id sama) dua kali berturut-turut | Kedua request dapat 200, TAPI efek samping (perubahan status, notifikasi) hanya terjadi **sekali** — request kedua terdeteksi lewat unique constraint `event_id` dan berhenti sebelum re-proses |
| 3 | Kirim payload dengan token/signature verifikasi tidak valid | Ditolak 401/403, tidak menyentuh data booking sama sekali |
| 4 | Kirim `invoice.expired` untuk booking yang sudah lebih dulu `paid` (event datang terlambat/salah urutan) | Tidak menimpa status `paid` yang sudah benar — urutan event tidak boleh dianggap selalu kronologis |
| 5 | Webhook `invoice.paid` datang setelah `hold` sudah keburu `expired` (dan stoknya sudah dikembalikan/direbut booking lain) | Lihat catatan skenario #5 di §4.2 — perilaku yang didokumentasikan di BOOKING-FLOW harus konsisten diuji di sini juga, karena ini persis titik temu race condition + idempotensi |
| 6 | Handler webhook melempar exception di tengah proses (mis. gagal kirim email) SETELAH status sudah tersimpan | Status booking tetap konsisten (`paid` tersimpan meski notifikasi gagal); notifikasi gagal di-*retry* lewat queue, bukan bikin seluruh request webhook gagal dan Xendit mengirim ulang lalu mendobelkan proses status |
| 7 | Payload webhook dengan field yang tidak dikenali/berubah format dari Xendit | Tidak crash — handler mengabaikan field asing dengan aman |

### 5.3 Cara mensimulasikan replay di test
Tidak perlu koneksi ke Xendit sungguhan — cukup simpan contoh payload JSON asli Xendit (dari dokumentasi/sandbox Xendit) sebagai fixture, lalu POST fixture yang sama ke endpoint webhook lokal dua kali dalam satu test (`postJson('/api/webhooks/xendit', $fixture)` dipanggil 2x), assert efek samping hanya sekali.

---

## 6. Area Lain (ringkas)

| Modul | Yang diuji | Rujukan |
|---|---|---|
| **Harga dinamis** | `price_overrides` menghasilkan harga efektif benar; harga **snapshot** di `booking_items` tidak berubah retroaktif kalau override diedit admin setelah booking dibuat; breakdown per-malam benar untuk booking yang melintasi periode promo | BOOKING-FLOW.md §9, ERD.md |
| **Refund** | Approve cancellation memicu `refunds` dengan `method` yang benar mengikuti `bookings.payment_method`; `auto_card` memanggil Xendit Refund API (di-*mock*, JANGAN pernah panggil API asli dari test); `manual_transfer` TIDAK mengeksekusi apa pun otomatis — hanya menunggu admin upload bukti; approval dan eksekusi refund sebagai dua langkah terpisah (segregation of duties Owner vs Owner+Finance) | ADMIN-PANEL.md §1.2, BOOKING-FLOW.md §10 |
| **RBAC** | Tiap kombinasi role × modul sesuai matrix permission (ADMIN-PANEL.md §1.2) — assert 403 untuk aksi yang tidak diizinkan per role (mis. Cleaning Staff tidak bisa lihat data keuangan; Front Desk tidak bisa approve cancellation) | ADMIN-PANEL.md §1 |
| **Multi-currency** | Estimasi harga IDR→USD/SGD/AUD dengan markup 3% benar; fallback saat API kurs gagal/timeout tidak membuat halaman crash | RENCANA-TEKNIS.md §10 |
| **Inventory & Cleaning** | `inventory_transactions` update `current_stock` benar (in/out); `cleaning_tasks` otomatis terbuat saat booking checkout (per tipe kamar, bukan per unit fisik) | ERD.md |
| **CMS (`content_blocks`)** | Fallback ke teks/gambar default kalau baris konten belum diisi admin; upload gambar tervalidasi (ukuran/format) | ADMIN-PANEL.md |
| **Booking code** | Format benar, tidak mengandung karakter ambigu, retry-on-collision bekerja (simulasikan collision paksa di test) | ERD.md §4.1 |

---

## 7. Yang Sengaja BELUM Bisa Diuji Penuh

Beberapa hal bergantung pada keputusan bisnis yang masih terbuka (lihat ERD.md §13, BOOKING-FLOW.md §11, ADMIN-PANEL.md §8) — testnya ditulis dengan asumsi sementara dan **perlu direvisi begitu keputusan final ada**, bukan diabaikan:

1. **Angka kebijakan refund** (persentase, jendela waktu H-) — test refund (§6) menguji *mekanisme* (auto vs manual, segregation of duties) dengan asumsi refund penuh sebagai default sementara; assert angka pastinya menyusul setelah kebijakan disepakati.
2. **`bookings.status` saat cancel-request** — apakah langsung berubah ke `cancel_requested` atau diam sampai admin memutuskan (API-CONTRACT.md §7). Test ditulis mengikuti keputusan yang berlaku saat implementasi; kalau keputusan berubah, test perlu di-update, bukan berarti test-nya "salah".

---

## 8. CI & Kapan Test Dijalankan

| Jenis test | Kapan dijalankan | Catatan |
|---|---|---|
| Unit + feature test (§3.1–3.2) | Tiap push/PR (GitHub Actions atau setara) | Database test terpisah dari dev/produksi; harus selesai cepat (idealnya < 5 menit) supaya tidak menghambat iterasi |
| Race condition test otomatis (§4.2, tabel skenario) | Tiap push/PR juga — ini regression test, bukan cuma exploratory | Sedikit lebih lambat (spawn proses paralel), tapi tetap bagian CI wajib karena inilah area paling rawan regresi diam-diam |
| Webhook idempotency test (§5.2) | Tiap push/PR | Pakai fixture payload statis, tidak butuh koneksi luar |
| Browser/e2e (§3.3) | Opsional — lihat §9 poin 3 | Kalau dibangun, jalankan lebih jarang (mis. sebelum deploy ke produksi) karena lebih lambat & lebih rapuh |
| Load test k6/Artillery (§4.3) | Manual, periodik — menjelang go-live & sebelum lonjakan trafik yang diperkirakan | Bukan bagian CI otomatis |

---

## 9. Yang Masih Perlu Diputuskan

1. **Pest vs PHPUnit murni** — rekomendasi Pest (§2) karena default modern & sintaks ringkas, tapi keputusan akhir tergantung preferensi siapa yang akan menulis/memelihara test.
2. **Target coverage** — apakah perlu angka minimum coverage (mis. 70-80%) yang ditegakkan di CI, atau cukup memastikan area kritis (§4, §5) selalu punya test tanpa target persentase global.
3. **Browser/e2e (Dusk) dibangun atau tidak** — berguna untuk regresi visual/alur penuh, tapi menambah beban maintenance untuk tim kecil; bisa ditunda sampai fitur inti stabil.
4. **Environment staging untuk load test** — perlu VPS staging terpisah dari produksi untuk menjalankan k6/Artillery dengan aman (§4.3), atau load test dilakukan di jam sepi langsung di produksi dengan hati-hati?

---

*Dokumen ini melengkapi [ERD.md](./ERD.md), [AVAILABILITY.md](./AVAILABILITY.md), [BOOKING-FLOW.md](./BOOKING-FLOW.md), dan [API-CONTRACT.md](./API-CONTRACT.md) — testnya mengikuti kontrak/skema yang didefinisikan di dokumen-dokumen tersebut.*
