-- ERD.md §6 — daftar barang inventory (linen, amenities, dsb). current_stock
-- dijaga konsisten oleh aplikasi tiap ada inventory_transactions baru
-- (012), bukan dihitung ulang live tiap query. min_threshold cuma indikator
-- visual "stok menipis" di admin, bukan alert otomatis (tier sederhana).

CREATE TABLE inventory_items (
    id             BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name           VARCHAR(255) NOT NULL,
    unit           VARCHAR(50) NOT NULL, -- mis. pcs, kg, liter
    current_stock  NUMERIC(12,2) NOT NULL DEFAULT 0,
    min_threshold  NUMERIC(12,2),
    category       VARCHAR(100),
    active         BOOLEAN NOT NULL DEFAULT TRUE,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at     TIMESTAMPTZ NOT NULL DEFAULT now()
);
