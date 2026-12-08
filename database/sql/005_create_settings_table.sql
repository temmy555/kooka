-- ERD.md §9 — key-value konfigurasi aplikasi, sengaja berdiri sendiri tanpa
-- relasi (tax_percent, currency_markup_percent, active_payment_methods
-- sebagai satu baris JSON array).

CREATE TABLE settings (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    key         VARCHAR(100) NOT NULL UNIQUE,
    value       TEXT NOT NULL,
    type        VARCHAR(10) NOT NULL CHECK (type IN ('string','number','boolean','json')),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);
