-- ERD.md §6 — pencatatan MANUAL masuk/keluar/koreksi stok. Tidak otomatis
-- terhubung ke purchases (014) atau konsumsi menu (keputusan 4 Juli 2026:
-- tier pencatatan sederhana).

CREATE TABLE inventory_transactions (
    id                 BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    inventory_item_id  BIGINT NOT NULL REFERENCES inventory_items(id) ON DELETE RESTRICT,
    type               VARCHAR(10) NOT NULL CHECK (type IN ('in','out','adjustment')),
    qty                NUMERIC(12,2) NOT NULL,
    date               DATE NOT NULL,
    note               VARCHAR(255),
    recorded_by        BIGINT NOT NULL REFERENCES admins(id) ON DELETE RESTRICT,
    created_at         TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at         TIMESTAMPTZ NOT NULL DEFAULT now()
);
