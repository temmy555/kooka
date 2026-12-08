-- Runner gabungan — jalankan semua migration inti secara berurutan lewat psql:
--   psql "postgresql://user:password@host:5432/kooka" -f 000_run_all.sql
--
-- \i adalah meta-command psql (path relatif terhadap lokasi file ini kalau
-- dijalankan dengan psql -f dari folder database/sql/).

\i 001_create_admins_table.sql
\i 002_create_rooms_table.sql
\i 003_create_services_table.sql
\i 004_create_menu_items_table.sql
\i 005_create_settings_table.sql
\i 006_create_content_blocks_table.sql
\i 007_create_price_overrides_table.sql
\i 008_create_stay_inventory_table.sql
\i 009_create_service_capacity_table.sql
\i 010_create_blocks_table.sql
\i 011_create_inventory_items_table.sql
\i 012_create_inventory_transactions_table.sql
\i 013_create_expenses_table.sql
\i 014_create_purchases_table.sql
\i 015_create_bookings_table.sql
\i 016_create_booking_items_table.sql
\i 017_create_cancellation_requests_table.sql
\i 018_create_refunds_table.sql
\i 019_create_cleaning_tasks_table.sql
\i 020_create_xendit_events_table.sql

-- Baris di bawah SENGAJA dikomentari — hanya jalankan kalau proyek murni
-- Postgres tanpa Laravel (lihat catatan di masing-masing file 090/091):
-- \i 090_optional_spatie_permission_tables.sql
-- \i 091_optional_spatie_activity_log_table.sql
