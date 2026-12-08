# Rencana Teknis — Website KOOKA Residence Surabaya

> Dokumen acuan arsitektur & stack untuk pengembangan versi produksi (backend nyata).
> Status: **draft untuk disepakati**. Tanggal: 28 Juni 2026.

---

## 1. Ringkasan

Membangun ulang website KOOKA Residence Surabaya (guesthouse/villa, Jl. Darmo Permai Selatan XVI/28) menggantikan situs Wix lama. Fitur inti: profil & pemasaran, katalog kamar + layanan/tur, menu makanan, **booking multi-item** (kamar + tur sekaligus), pembayaran online (Xendit), halaman **Kelola Pesanan** (kode + email, tanpa login tamu), serta **dashboard admin** untuk pemilik. Bilingual ID/EN dan multi-currency (IDR/USD/SGD/AUD, tampilan saja — penagihan final IDR).

Saat ini sudah ada **prototipe statis** (HTML/CSS/JS) yang memvalidasi tampilan dan alur. Dokumen ini menetapkan stack & arsitektur untuk versi produksi.

---

## 2. Keputusan Stack

**Pilihan: Laravel 13 + Filament (PHP), database PostgreSQL/MySQL, Xendit, hosting VPS.**

> **Update 4 Jul 2026**: revisi dari pilihan awal Laravel 11 (28 Jun 2026). Per cek terbaru, Laravel 11 sudah **habis masa security support**-nya (berakhir 12 Maret 2026) — tidak layak dipakai untuk proyek baru. Laravel 12 (rilis Feb 2025) masih dapat security fix sampai Feb 2027, tapi *active support*-nya berakhir ~pertengahan Agustus 2026 — terlalu dekat untuk proyek yang baru mulai dibangun sekarang. **Laravel 13** (rilis 17 Mar 2026) adalah major terbaru: bug fix sampai Q3 2027, security fix sampai Q1 2028 — pilihan paling aman untuk proyek yang mulai coding di titik waktu ini. Konsekuensi: **PHP minimum naik ke 8.3** (Laravel 13 mendukung PHP 8.3–8.5; Laravel 11 sebelumnya cukup 8.2) — pastikan VPS/hosting yang dipilih menyediakan PHP 8.3 ke atas.

| Komponen | Teknologi | Alasan |
|---|---|---|
| Aplikasi web | **Laravel 13** (PHP 8.3+, Blade atau Inertia+Vue) | Major terbaru dengan masa dukungan terpanjang saat proyek ini mulai dibangun (lihat catatan revisi di atas); matang untuk pola booking (CRUD + jadwal + queue), talenta PHP melimpah di Surabaya |
| Panel admin | **Filament** | Dashboard admin (kamar, harga, ketersediaan, pesanan, status) nyaris siap pakai — penghemat waktu terbesar |
| Database | **PostgreSQL** (atau MySQL) | Relasional, andal, dukungan transaksi untuk anti double-booking |
| Pembayaran | **Xendit** (PHP SDK) | Gateway populer di Indonesia: QRIS, VA, e-wallet, kartu |
| Email | SMTP / Mailgun / Resend | Konfirmasi & notifikasi |
| WhatsApp | Fonnte / Wablas / WA Cloud API | Notifikasi via WA sangat efektif di Indonesia |
| Cache / Queue / Session | **Redis** | Satu service untuk tiga driver Laravel (`cache`, `queue`, `session`) — dipakai untuk: queue notifikasi email/WA (§7) supaya tidak memblokir request, cache katalog & harga (`rooms`/`services`/`menu_items`/`price_overrides`, di-*invalidate* saat admin simpan perubahan), dan rate limiting endpoint publik (`bookings/lookup`, `availability/check`) sebagai lapisan pertahanan tambahan terhadap percobaan menebak kode booking. Ringan (in-memory), tidak berat untuk VPS kecil — kalau ingin paling sederhana dulu, bisa mulai dengan driver `database` bawaan Laravel dan naik ke Redis saat skala/trafik membutuhkan |
| Hosting | VPS (Niagahoster/Biznet/DigitalOcean) | Murah (~$5–10/bln), kontrol penuh, SSL gratis Let's Encrypt |

**Alternatif yang dipertimbangkan (tidak dipilih sekarang):**
- **Next.js + Supabase/Postgres (JS/TS)** — bagus & satu bahasa, tapi panel admin harus dibangun lebih banyak dibanding Filament. Layak ditinjau ulang jika tim ke depan berbasis JavaScript.
- **Frontend statis + Supabase (BaaS)** — paling hemat kode, tapi kurang fleksibel untuk logika booking yang kompleks.

---

## 3. Arsitektur

### 3.1 Keputusan: Modular Monolith (UI + API satu aplikasi) + DB terpisah

Aplikasi dibangun sebagai **satu aplikasi Laravel** yang merender UI sekaligus menjalankan logika bisnis; **database adalah tier tersendiri**. Ini setara *2 unit deploy* (app + DB) yang sederhana, namun **kode ditata berlapis** agar bersih dan bisa berkembang.

**Mengapa bukan decoupled (SPA + API terpisah)?**
- Skala guesthouse kecil & tim kecil → monolith jauh lebih cepat dibangun, murah, dan ringan operasional.
- SEO penting (situs hotel dicari via Google) → server-render lebih mudah di monolith.
- Decoupled baru sepadan bila ada banyak klien (web + mobile + integrasi), tim besar, atau skala tinggi.

**Tetap future-proof:** logika ditaruh di *Service layer*, sehingga sebagian bisa di-*expose* sebagai API JSON kapan pun (untuk webhook, widget booking, atau app mobile) tanpa menulis ulang.

### 3.2 Lapisan di dalam monolith

```
Request
  → Route (web / api)
    → Controller (tipis, hanya orkestrasi)
      → Service (logika bisnis: booking, availability, payment)
        → Model / Repository (akses data)
          → Database
```

- **Rute web**: halaman publik (Blade/Inertia) + panel admin (Filament).
- **Rute api (tipis)**: endpoint yang memang butuh JSON — **webhook Xendit**, cek ketersediaan, submit booking dari frontend.

### 3.3 Diagram komponen (logis)

```
[ Pengunjung ]                         [ Pemilik / Admin ]
      |                                        |
      v                                        v
+-------------------- Aplikasi Laravel --------------------+
|  Web (Blade/Inertia)      Filament Admin                 |
|  API tipis (booking, webhook)                            |
|  Service layer (Booking, Availability, Payment, Notify)  |
+----------------------------------------------------------+
        |                 |                  |
        v                 v                  v
   [ PostgreSQL ]    [ Xendit ]      [ Email / WhatsApp ]
```

---

## 4. Skema Database (inti)

| Tabel | Kolom utama | Catatan |
|---|---|---|
| `rooms` | id, type, name_id, name_en, desc_id, desc_en, price_idr, capacity, beds, images, active | Kamar (per malam) |
| `services` | id, name_id/en, unit (`night`/`hour`/`day`/`session`), price_idr, capacity, duration, images, active | Layanan/tur multi-unit |
| `menu_items` | id, category, name_id/en, desc_id/en, price_idr, variants(json), tags(json), image | Menu makanan |
| `bookings` | id, **code**, guest_name, guest_email, guest_phone, note, **status**, subtotal_idr, tax_idr, total_idr, display_currency, payment_method, **xendit_invoice_id**, paid_at, created_at | 1 pesanan = banyak item |
| `booking_items` | id, booking_id, bookable_type, bookable_id, unit, qty, price_idr, subtotal_idr, **schedule_json** | schedule_json: {checkin, checkout, date, time, hours, days, participants, guests} |
| `availability` / `room_blocks` | id, room_id, date_start, date_end, source | Mencegah double-booking — detail di [AVAILABILITY.md](./AVAILABILITY.md) |
| `admins` | id, name, email, password | User Filament (login admin saja) |
| `refunds` *(menyusul)* | id, booking_id, amount_idr, method, xendit_refund_id/proof, status | **Ditunda** — lihat §9 |

**Status pesanan:** `pending` → `paid`/`confirmed` → `cancelled` (+ nanti `refunded`/`partially_refunded`).

---

## 5. Alur Pembayaran (Xendit)

1. Tamu menyelesaikan keranjang → submit data tamu.
2. Server membuat **invoice Xendit** (jumlah dalam **IDR**) → tamu diarahkan/ditampilkan opsi bayar (QRIS/VA/e-wallet/kartu).
3. Tamu membayar.
4. **Xendit memanggil webhook** server → server memverifikasi & menandai `bookings.status = paid`, simpan `xendit_invoice_id`, `paid_at`.
5. Server mengirim **konfirmasi via email + WhatsApp** beserta kode booking.

> Prinsip wajib: status "berhasil" **tidak boleh** dipercaya dari sisi browser — sumber kebenaran adalah webhook server.

**Mata uang:** harga disimpan dalam **IDR** (sumber kebenaran). Tampilan USD/SGD/AUD hanya estimasi (kurs live + buffer); penagihan final tetap IDR.

---

## 6. Akses & Akun

- **Tamu: tanpa akun.** Konfirmasi via email/WA + **kode booking**.
- **Kelola Pesanan**: lookup via **kode booking + email** (dipasangkan demi keamanan; kode harus sulit ditebak). Di produksi, halaman ini membaca dari database (di prototipe: localStorage).
- **Admin/Pemilik: wajib login** (Filament) untuk mengelola katalog, ketersediaan, pesanan, dan (nanti) refund.

---

## 7. Notifikasi

- **Email**: konfirmasi booking, perubahan status. Via SMTP/Mailgun/Resend.
- **WhatsApp**: konfirmasi & pengingat — provider lokal (Fonnte/Wablas) atau WA Cloud API resmi.
- Dikirim lewat **queue** Laravel (driver **Redis**, §2) agar tidak memblokir request.

---

## 8. Urutan Implementasi (milestone)

| Tahap | Hasil |
|---|---|
| 1 | Setup Laravel + DB + model + **panel admin Filament** (kelola kamar/layanan/menu/harga) |
| 2 | Situs publik (port desain prototipe ke Blade/Inertia) menarik katalog dari DB |
| 3 | Alur booking + **cek ketersediaan** + buat invoice Xendit + **webhook** → lunas → email/WA |
| 4 | Halaman **Kelola Pesanan** (kode+email) membaca DB |
| 5 | Manajemen pesanan & status di admin |
| 6 | (Lanjutan) **Refund**, sinkron channel (Booking.com/Airbnb), analitik |

---

## 9. Ditunda & Rencana Masa Depan

- **Refund & kebijakan pembatalan** — sengaja **ditunda** atas keputusan pemilik. Poin penting yang harus ditinjau sebelum dibangun: pembatalan sebagai *request + persetujuan admin* (bukan refund instan); kebijakan jendela waktu; mekanisme refund per metode bayar (kartu via Xendit, VA/QRIS sering transfer manual); biaya gateway/MDR umumnya tidak kembali. (Lihat catatan kebijakan terpisah.)
- **Channel manager** (sinkron Booking.com/Airbnb) bila kanal distribusi bertambah.
- **App mobile / API publik** — tinggal expose Service layer sebagai REST API.

---

## 10. Pemetaan dari Prototipe Saat Ini

Aset prototipe yang bisa dipakai ulang:
- **Desain & komponen UI** (CSS, layout, header/footer, kartu) → ke Blade/Inertia.
- **Logika i18n** (`js/i18n.js`) → paket i18n Laravel atau tetap di frontend.
- **Multi-currency** (`js/currency.js`) → logika konversi pindah ke server/util.
- **Katalog** (`js/rooms.js`, `js/menu.js`) → seed/isi tabel `rooms`, `services`, `menu_items`.
- **Alur booking & keranjang** (`js/booking.js`) → jadi acuan UX; logika harga/pajak pindah ke Service backend.
- **Kelola Pesanan** (`js/manage.js`) → ganti `localStorage` dengan query DB.

---

## 11. Estimasi Biaya (kasar)

- VPS: ~$5–10/bln · Domain: sudah ada · SSL: gratis (Let's Encrypt)
- Xendit: per-transaksi (MDR ~0.7–2.9% tergantung metode)
- Provider WhatsApp & email: relatif murah

---

## 12. Logging Aplikasi (Log Teknis)

> Perlu dibedakan dari **Activity Log** (`spatie/laravel-activitylog`, ADMIN-PANEL.md §5) — itu mencatat AKSI BISNIS (siapa approve pembatalan, siapa ubah harga) ke database untuk ditampilkan di panel admin. Bagian ini soal **log teknis aplikasi** (`storage/logs/`) — error, request, event sistem — untuk developer men-debug masalah produksi, bukan untuk dilihat admin di UI.

### 12.1 Rotasi per jam, bukan per hari

Driver bawaan Laravel (`daily`) hanya rotasi **per hari** (`laravel-2026-07-04.log`). Untuk KOOKA, rotasi **per jam** lebih rapi: kalau ada laporan masalah ("tamu bilang error jam 14-an"), tinggal buka satu file kecil untuk jam itu, bukan menyisir satu file besar berisi log seharian penuh.

Implementasi: channel custom Monolog di `config/logging.php` (bukan driver `daily` bawaan) — pakai `Monolog\Handler\RotatingFileHandler` dengan `filenameFormat` yang menyertakan jam, atau channel factory sendiri (pola sama seperti `tap`/custom channel bawaan Laravel).

Nama file: `storage/logs/kooka-{Y-m-d}-{H}.log`, contoh `kooka-2026-07-04-14.log`.

### 12.2 Format rapi & bisa dibaca

- `LineFormatter` dengan pola jelas per baris (`[jam] level: pesan {context}`) — bukan JSON mentah yang susah dibaca manual langsung di VPS/terminal.
- Level dipisah sesuai kepentingan: `error`/`critical` selalu dicatat penuh; `info`/`debug` di produksi cukup untuk event penting (booking dibuat, webhook diterima, refund dieksekusi) supaya file tidak penuh noise yang tidak berguna.

### 12.3 Channel terpisah untuk dua area paling kritis

Ini pelengkap sisi produksi dari dua fokus [TESTING-STRATEGY.md](./TESTING-STRATEGY.md) — test otomatis membuktikan logikanya benar, tapi log produksi tetap perlu untuk kasus tak terduga di lapangan:

- **`xendit`** — payload webhook mentah + hasil pemrosesan (`event_id`, status, terdeteksi idempoten/duplikat atau tidak) — sangat membantu kalau ada dispute pembayaran/refund.
- **`booking`** — tiap percobaan lock ketersediaan (sukses/gagal/rollback) — membantu telusur kalau ada laporan "slot yang tadi kosong kok jadi penuh".

### 12.4 Retensi & disk space

VPS kecil (~$5–10/bln, §2) tidak punya disk tak terbatas, dan rotasi per jam berarti jauh lebih banyak file dibanding per hari. Perlu batas retensi otomatis (hapus file lebih lama dari **N hari** — angka pasti belum diputuskan, lihat PRD.md §12) lewat Laravel scheduler harian, bukan dibersihkan manual.

---

*Catatan: dokumen ini fokus pada keputusan arsitektur tingkat tinggi. Detail implementasi (struktur folder, kontrak API, skema availability final) dibahas pada tahap berikutnya.*
