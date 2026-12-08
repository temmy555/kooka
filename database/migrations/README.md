# Migrations — KOOKA Residence Surabaya

Diturunkan langsung dari [`docs/ERD.md`](../../docs/ERD.md). 20 file di folder ini sudah urut sesuai dependency foreign key (jalankan `php artisan migrate` apa adanya, tanpa perlu diurutkan ulang).

## Prasyarat sebelum `php artisan migrate`

Dua migration di `docs/ERD.md` §12 **tidak** ditulis manual di sini karena disediakan otomatis oleh package — harus dipasang lebih dulu:

```bash
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"

composer require spatie/laravel-activitylog
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"
```

Ini menghasilkan migration untuk `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (spatie/laravel-permission) dan `activity_log` (spatie/laravel-activitylog). Publish keduanya **sebelum** `php artisan migrate` supaya masuk dalam satu batch bersama 20 file di folder ini. Setelah migrate, seed 4 role sesuai ADMIN-PANEL.md §1.1: **Owner, Front Desk, Finance, Cleaning Staff** — beserta permission per modul dari matrix di ADMIN-PANEL.md §1.2 (belum dibuatkan seeder-nya di sini, menyusul saat implementasi resource Filament).

## Tabel yang SENGAJA tidak dibuat dulu

`room_units` dan `stay_assignments` (ERD.md §2, §3, §13) — ditunda sesuai keputusan 4 Juli 2026, karena anti-overbooking sudah aman lewat `stay_inventory` dan jadwal cleaning cukup per tipe kamar. Jangan tambahkan migration untuk keduanya sampai ada keputusan baru dari pemilik.

`refunds` yang di-**besaran/kebijakan**-nya (persentase refund, jendela waktu H-) masih menunggu keputusan pemilik (memori `kooka-refund-deferred`) — tapi tabelnya **sudah** dibuat di sini karena mekanisme eksekusinya (auto kartu / manual transfer) sudah didesain. Jangan bingung dua hal ini: skema sudah ada, angka kebijakannya yang belum.

## Keputusan foreign key delete rule

Karena `docs/ERD.md` prinsip di §11 menekankan "jangan hapus data historis", delete rule dipilih dengan pola berikut, bukan asal `cascadeOnDelete()` semua:

| Referensi FK | Rule | Alasan |
|---|---|---|
| `*.recorded_by` / `*.created_by` / `*.initiated_by` → `admins` (kolom wajib/tidak nullable) | `restrictOnDelete()` | Mencegah akun admin terhapus kalau masih punya riwayat transaksi/keputusan — kalau admin resign, nonaktifkan akunnya (login-nya), jangan dihapus barisnya |
| `*.resolved_by` / `*.completed_by` → `admins` (kolom nullable) | `nullOnDelete()` | Boleh null karena kolomnya memang nullable — riwayat tetap ada, cuma "siapa"-nya jadi kosong |
| `stay_inventory.room_type_id`, `service_capacity.service_id`, `cleaning_tasks.room_type_id` → `rooms`/`services` | `restrictOnDelete()` | Tipe kamar/layanan yang masih punya riwayat inventaris/cleaning tidak boleh dihapus — nonaktifkan lewat `active=false`, bukan hapus baris |
| `booking_items`, `cancellation_requests`, `refunds` → `bookings` | `cascadeOnDelete()` | Relasi komposisi murni — baris ini tidak punya arti tanpa booking induknya |
| `purchases.inventory_item_id`, `cleaning_tasks.booking_item_id`, `refunds.cancellation_request_id` (kolom nullable) | `nullOnDelete()` | Tag/link opsional, boleh hilang tanpa merusak baris utama |

## Kolom timestamp yang menyimpang dari pola standar Laravel

Sesuai literal `docs/ERD.md`, dua tabel sengaja **tidak** memakai `$table->timestamps()` penuh:

- `expenses` — hanya `created_at` (catatan pengeluaran dianggap sekali catat, bukan diedit berulang). Model Eloquent perlu `const UPDATED_AT = null;`.
- `content_blocks` — hanya `updated_at` (yang penting kapan konten terakhir diubah admin). Model Eloquent perlu `const CREATED_AT = null;`.

Tabel lain semuanya diberi `$table->timestamps()` standar sebagai default Laravel yang wajar, walau sebagian tidak eksplisit disebutkan di `docs/ERD.md` (mis. `menu_items`, `stay_inventory` tidak — lihat catatan berikut).

**Pengecualian lain:** `stay_inventory` dan `service_capacity` **tidak** diberi `timestamps()` sama sekali, mengikuti sifatnya sebagai ledger/counter yang di-update lewat guarded UPDATE (AVAILABILITY.md §5), bukan record yang butuh riwayat audit per baris.

## Urutan file

```
000001 admins
000002 rooms
000003 services
000004 menu_items
000005 settings
000006 content_blocks
000007 price_overrides
000008 stay_inventory
000009 service_capacity
000010 blocks
000011 inventory_items
000012 inventory_transactions
000013 expenses
000014 purchases
000015 bookings
000016 booking_items
000017 cancellation_requests
000018 refunds
000019 cleaning_tasks
000020 xendit_events
```

## Yang belum ada di sini (menyusul saat implementasi)

- Seeder role & permission (ADMIN-PANEL.md §1)
- Seeder data awal katalog (rooms/services/menu_items) dari `js/rooms.js`, `js/menu.js` prototipe
- Model Eloquent, factory, relasi polymorphic (`bookable()`, `blockable()`) di level aplikasi
