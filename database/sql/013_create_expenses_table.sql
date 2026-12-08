-- ERD.md §5 — pencatatan pengeluaran sederhana. Hanya created_at (bukan
-- updated_at) sesuai ERD.md — catatan pengeluaran dianggap sekali catat,
-- bukan diedit berulang.

CREATE TABLE expenses (
    id           BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    category     VARCHAR(100) NOT NULL, -- mis. Listrik, Gaji, Maintenance
    description  VARCHAR(255) NOT NULL,
    amount_idr   INTEGER NOT NULL CHECK (amount_idr >= 0),
    date         DATE NOT NULL,
    proof_file   VARCHAR(255),
    recorded_by  BIGINT NOT NULL REFERENCES admins(id) ON DELETE RESTRICT,
    created_at   TIMESTAMPTZ NOT NULL DEFAULT now()
);
