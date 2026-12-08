-- ERD.md §5 — pencatatan pembelian. inventory_item_id HANYA tag opsional
-- untuk pelaporan silang, TIDAK otomatis menambah stok di inventory_items
-- (keputusan 4 Juli 2026: tier pencatatan sederhana).

CREATE TABLE purchases (
    id                 BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    item_name          VARCHAR(255) NOT NULL,
    supplier           VARCHAR(255),
    qty                NUMERIC(12,2) NOT NULL,
    unit               VARCHAR(50) NOT NULL, -- mis. pcs, kg, liter
    unit_cost_idr      INTEGER NOT NULL CHECK (unit_cost_idr >= 0),
    total_idr          INTEGER NOT NULL CHECK (total_idr >= 0),
    date               DATE NOT NULL,
    inventory_item_id  BIGINT REFERENCES inventory_items(id) ON DELETE SET NULL,
    proof_file         VARCHAR(255),
    recorded_by        BIGINT NOT NULL REFERENCES admins(id) ON DELETE RESTRICT,
    created_at         TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at         TIMESTAMPTZ NOT NULL DEFAULT now()
);
