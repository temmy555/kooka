# SQL Migrations (PostgreSQL) — KOOKA Residence Surabaya

Versi murni SQL dari skema di [`docs/ERD.md`](../../docs/ERD.md), untuk PostgreSQL — bisa langsung dijalankan lewat `psql` tanpa perlu Laravel/PHP terpasang. Menggantikan pendekatan migration PHP sebelumnya (masih ada di `database/migrations/` kalau nanti tetap butuh versi Laravel).

## Cara pakai

```bash
# Sekali jalan, urut otomatis (dari folder ini):
psql "postgresql://user:password@host:5432/kooka" -f 000_run_all.sql

# Atau satu per satu manual, dalam urutan nomor filenya (001, 002, dst)
psql "postgresql://user:password@host:5432/kooka" -f 001_create_admins_table.sql
psql "postgresql://user:password@host:5432/kooka" -f 002_create_rooms_table.sql
# ...dan seterusnya
```

Rollback (hapus semua tabel — hati-hati, menghapus data):

```bash
psql "postgresql://user:password@host:5432/kooka" -f 999_rollback_drop_all.sql
```

## Keputusan teknis khusus versi SQL ini

- **Primary key**: `BIGINT GENERATED ALWAYS AS IDENTITY` (standar SQL modern), bukan `SERIAL` lama.
- **Enum**: dipilih **`VARCHAR` + `CHECK (kolom IN (...))`**, bukan native `CREATE TYPE ... AS ENUM`. Alasan: skema ini masih berkembang (status `refunded` baru ditambahkan belakangan) — menambah nilai enum di Postgres native (`ALTER TYPE ... ADD VALUE`) punya keterbatasan transaksi, sedangkan mengubah `CHECK` constraint (`DROP CONSTRAINT` + `ADD CONSTRAINT`) jauh lebih fleksibel untuk skema yang masih sering direvisi.
- **Uang & kuantitas**: kolom seperti `price_idr`, `amount_idr`, `qty`, `capacity` diberi `CHECK (... >= 0)` — Postgres tidak punya tipe "unsigned" seperti MySQL/Laravel, jadi non-negatif ditegakkan lewat constraint eksplisit.
- **Timestamp**: `TIMESTAMPTZ` (with time zone), bukan `TIMESTAMP` polos — relevan karena situs melayani tamu lintas zona waktu (BOOKING-FLOW.md, tamu mancanegara). Kolom tanggal murni (`date`, `checkin`, `date_start`, dsb.) tetap `DATE` tanpa komponen waktu, sesuai AVAILABILITY.md ("tanggal malam disimpan sebagai DATE").
- **JSON**: dipakai `JSONB` (bukan `JSON` biasa) — tipe biner Postgres yang bisa diindeks & di-query lebih efisien.
- **`updated_at` tidak auto-update di level database** — kolom ini punya default `now()` saat baris dibuat, tapi tidak ada trigger Postgres yang menimpanya otomatis saat `UPDATE`. Asumsinya aplikasi (Eloquent, kalau nanti pakai Laravel) yang mengatur ini. **Kalau proyek berjalan murni tanpa ORM**, tambahkan trigger berikut secara manual di tabel yang butuh:

  ```sql
  CREATE OR REPLACE FUNCTION set_updated_at()
  RETURNS TRIGGER AS $$
  BEGIN
    NEW.updated_at = now();
    RETURN NEW;
  END;
  $$ LANGUAGE plpgsql;

  CREATE TRIGGER trg_set_updated_at
  BEFORE UPDATE ON <nama_tabel>
  FOR EACH ROW EXECUTE FUNCTION set_updated_at();
  ```

## Keputusan foreign key delete rule (sama seperti versi PHP)

| Referensi FK | Rule | Alasan |
|---|---|---|
| `*.recorded_by` / `*.created_by` / `*.initiated_by` → `admins` (kolom wajib) | `ON DELETE RESTRICT` | Cegah akun admin terhapus kalau masih punya riwayat transaksi — nonaktifkan login-nya, jangan hapus barisnya |
| `*.resolved_by` / `*.completed_by` → `admins` (kolom nullable) | `ON DELETE SET NULL` | Riwayat tetap ada, "siapa"-nya jadi kosong |
| `stay_inventory.room_type_id`, `service_capacity.service_id`, `cleaning_tasks.room_type_id` → `rooms`/`services` | `ON DELETE RESTRICT` | Tipe kamar/layanan dengan riwayat tidak boleh dihapus — nonaktifkan lewat `active=false` |
| `booking_items`, `cancellation_requests`, `refunds` → `bookings` | `ON DELETE CASCADE` | Relasi komposisi murni, tidak berarti tanpa booking induknya |
| `purchases.inventory_item_id`, `cleaning_tasks.booking_item_id`, `refunds.cancellation_request_id` (nullable) | `ON DELETE SET NULL` | Tag/link opsional |

## Tabel yang SENGAJA tidak dibuat dulu

`room_units` dan `stay_assignments` — ditunda sesuai keputusan 4 Juli 2026 (ERD.md §2, §3, §13); anti-overbooking sudah aman lewat `stay_inventory`, jadwal cleaning cukup per tipe kamar. Jangan tambahkan file SQL untuk keduanya sampai ada keputusan baru dari pemilik.

Angka kebijakan refund (persentase, jendela waktu H-) masih menunggu keputusan pemilik (memori `kooka-refund-deferred`) — tabel `refunds` sendiri **sudah** dibuat karena mekanismenya (auto kartu / manual transfer) sudah didesain.

## Urutan file (dependency FK)

```
001 admins
002 rooms
003 services
004 menu_items
005 settings
006 content_blocks
007 price_overrides
008 stay_inventory
009 service_capacity
010 blocks
011 inventory_items
012 inventory_transactions
013 expenses
014 purchases
015 bookings
016 booking_items
017 cancellation_requests
018 refunds
019 cleaning_tasks
020 xendit_events

090 (opsional) tabel spatie/laravel-permission
091 (opsional) tabel spatie/laravel-activitylog
```

## Belum ada di sini (menyusul saat implementasi)

- Seed data role & permission (Owner/Front Desk/Finance/Cleaning Staff — ADMIN-PANEL.md §1)
- Seed data awal katalog (rooms/services/menu_items) dari `js/rooms.js`, `js/menu.js` prototipe
- Trigger `updated_at` otomatis (lihat catatan di atas), kalau tidak pakai ORM
