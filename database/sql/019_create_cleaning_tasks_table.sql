-- ERD.md §7 — jadwal cleaning PER TIPE KAMAR (bukan per unit fisik, sesuai
-- keputusan 4 Juli 2026 — konsisten dengan penundaan room_units).
-- booking_item_id diisi kalau task dipicu otomatis saat checkout; null
-- kalau dibuat manual/rutin oleh admin.

CREATE TABLE cleaning_tasks (
    id               BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    room_type_id     BIGINT NOT NULL REFERENCES rooms(id) ON DELETE RESTRICT,
    booking_item_id  BIGINT REFERENCES booking_items(id) ON DELETE SET NULL,
    trigger_source   VARCHAR(10) NOT NULL CHECK (trigger_source IN ('checkout','manual','recurring')),
    due_date         DATE NOT NULL,
    status           VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','done')),
    completed_by     BIGINT REFERENCES admins(id) ON DELETE SET NULL,
    completed_at     TIMESTAMPTZ,
    notes            TEXT,
    created_at       TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at       TIMESTAMPTZ NOT NULL DEFAULT now()
);
