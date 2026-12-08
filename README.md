# KOOKA Residence Surabaya

Website + sistem operasional guesthouse (booking, pembayaran, panel admin). Dibangun di atas Laravel 13 + Filament + PostgreSQL + Redis + Xendit.

Semua keputusan desain & arsitektur ada di [`docs/`](./docs) — mulai dari [docs/PRD.md](./docs/PRD.md) untuk gambaran lengkap, atau [docs/IMPLEMENTATION-PLAN.md](./docs/IMPLEMENTATION-PLAN.md) untuk urutan pengerjaan.

## Setup Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate

# Siapkan database PostgreSQL kosong bernama `kooka` dulu, lalu:
php artisan migrate
php artisan db:seed
php artisan storage:link

npm install
npm run dev
```

Butuh PHP 8.3+, Composer, PostgreSQL, Redis. Lihat [docs/RENCANA-TEKNIS.md §2](./docs/RENCANA-TEKNIS.md) untuk alasan tiap pilihan stack.

Setelah seed, satu akun Owner tersedia di `/admin` — email `owner@kookaresidencesurabaya.com`, **ganti password segera** lewat panel.

Sebelum Tahap 5 (Xendit), tempel `XENDIT_SECRET_KEY` dan `XENDIT_WEBHOOK_TOKEN` dari dashboard Xendit ke `.env` lokal (bukan `.env.example`).

## Struktur

- `app/`, `bootstrap/`, `config/`, `routes/`, `resources/`, `public/`, `storage/`, `tests/` — struktur standar Laravel 13.
- `app/Filament/Resources/` — 14 Filament resource (Bookings, Rooms, Services, MenuItems, ContentBlocks, GalleryItems, PriceOverrides, CancellationRequests, Refunds, CleaningTasks, Expenses, Purchases, InventoryItems, Blocks).
- `app/Models/` — 21 model Eloquent.
- `app/Services/` — BookingService, AvailabilityService, XenditService, InventoryService, CleaningTaskService, RefundService.
- `app/Support/` — MediaUrlResolver, GalleryPresenter (helper stateless yang dipakai bersama lebih dari satu controller).
- `database/migrations/` — 26 migration (ERD.md §12 + gallery_items, video_path content_blocks).
- `database/sql/` — versi raw PostgreSQL SQL dari migration yang sama (referensi/alternatif non-Laravel).
- `docs/` — seluruh dokumen desain (arsitektur, availability, alur booking, design system, admin panel, ERD, API contract, testing strategy, PRD, rencana implementasi).
- `index.html`, `booking.html`, `manage.html`, `menu.html`, `css/`, `js/` — prototipe statis awal; situs publik sudah di-port ke Blade (Tahap 3).

## Status

**186 test, semua lulus.** Tahap 0–10 selesai + beberapa fitur tambahan. Tahap 11 sebagian (dashboard widget selesai, sisanya terbuka).

| Tahap | Keterangan | Status |
|---|---|---|
| 0 | Setup environment (Laravel, Redis, Xendit sandbox, CI) | ✅ |
| 1 | Auth + RBAC (Filament Shield, 4 role, akun Owner) | ✅ |
| 2 | Katalog admin (Rooms, Services, Menu Items + seed) | ✅ |
| 3 | Situs publik dari DB (landing page, halaman menu, galeri) | ✅ |
| 4 | Availability + anti-overbooking + test konkurensi | ✅ |
| 5 | Booking + Xendit + webhook + test idempotensi | ✅ |
| 6 | Kelola Pesanan (check-in/check-out, kalender okupansi) — **MVP** | ✅ |
| 7 | Pembatalan + Refund (kebijakan refund bertingkat) | ✅ |
| 8 | Harga dinamis (diskon, override per tanggal) | ✅ |
| 9 | Housekeeping (cleaning task otomatis saat checkout) | ✅ |
| 10 | CMS landing page + Keuangan (Expense, Purchase, Inventory) | ✅ |
| 11 | Dashboard widgets | ✅ |
| 11 | Laporan Laba-Rugi, Settings ke DB, 2FA, Activity log penuh, Hardening, Deployment produksi | ⬜ |

Lihat [docs/IMPLEMENTATION-PLAN.md](./docs/IMPLEMENTATION-PLAN.md) untuk detail tiap tahap dan keputusan yang masih terbuka.
