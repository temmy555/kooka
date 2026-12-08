-- AVAILABILITY.md §3 / ERD.md §3 — kapasitas layanan per tanggal/slot jam.
-- slot_start NULL untuk layanan berunit 'day'. Catatan: Postgres mengizinkan
-- banyak NULL dalam UNIQUE (service_id, date, slot_start) — cukup aman
-- selama aplikasi tidak sengaja menulis baris ganda untuk layanan 'day'
-- yang sama di tanggal yang sama.

CREATE TABLE service_capacity (
    id               BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    service_id       BIGINT NOT NULL REFERENCES services(id) ON DELETE RESTRICT,
    date             DATE NOT NULL,
    slot_start       TIME,
    capacity_total   SMALLINT NOT NULL CHECK (capacity_total >= 0),
    capacity_booked  SMALLINT NOT NULL DEFAULT 0 CHECK (capacity_booked >= 0),

    UNIQUE (service_id, date, slot_start)
);
