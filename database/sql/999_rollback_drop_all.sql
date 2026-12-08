-- Rollback penuh — drop semua tabel dalam URUTAN TERBALIK dari pembuatan
-- (child dulu baru parent), supaya tidak kena error dependency FK.
-- HATI-HATI: ini menghapus SEMUA data. Pakai CASCADE sebagai jaring
-- pengaman kalau ada FK yang tidak sengaja terlewat urutannya.

DROP TABLE IF EXISTS activity_log CASCADE;              -- 091 (opsional)
DROP TABLE IF EXISTS role_has_permissions CASCADE;       -- 090 (opsional)
DROP TABLE IF EXISTS model_has_roles CASCADE;            -- 090 (opsional)
DROP TABLE IF EXISTS model_has_permissions CASCADE;      -- 090 (opsional)
DROP TABLE IF EXISTS roles CASCADE;                      -- 090 (opsional)
DROP TABLE IF EXISTS permissions CASCADE;                -- 090 (opsional)

DROP TABLE IF EXISTS xendit_events CASCADE;              -- 020
DROP TABLE IF EXISTS cleaning_tasks CASCADE;              -- 019
DROP TABLE IF EXISTS refunds CASCADE;                     -- 018
DROP TABLE IF EXISTS cancellation_requests CASCADE;       -- 017
DROP TABLE IF EXISTS booking_items CASCADE;               -- 016
DROP TABLE IF EXISTS bookings CASCADE;                    -- 015
DROP TABLE IF EXISTS purchases CASCADE;                   -- 014
DROP TABLE IF EXISTS expenses CASCADE;                    -- 013
DROP TABLE IF EXISTS inventory_transactions CASCADE;      -- 012
DROP TABLE IF EXISTS inventory_items CASCADE;             -- 011
DROP TABLE IF EXISTS blocks CASCADE;                      -- 010
DROP TABLE IF EXISTS service_capacity CASCADE;            -- 009
DROP TABLE IF EXISTS stay_inventory CASCADE;               -- 008
DROP TABLE IF EXISTS price_overrides CASCADE;             -- 007
DROP TABLE IF EXISTS content_blocks CASCADE;              -- 006
DROP TABLE IF EXISTS settings CASCADE;                    -- 005
DROP TABLE IF EXISTS menu_items CASCADE;                  -- 004
DROP TABLE IF EXISTS services CASCADE;                    -- 003
DROP TABLE IF EXISTS rooms CASCADE;                       -- 002
DROP TABLE IF EXISTS admins CASCADE;                      -- 001
