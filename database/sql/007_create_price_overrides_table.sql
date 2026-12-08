-- ERD.md §2 — diskon coret & harga tanggal merah/hari libur, satu tabel
-- untuk keduanya. bookable_type/bookable_id polymorphic ke rooms/services
-- TANPA foreign key constraint keras (ERD.md prinsip #4) — integritasnya
-- dijaga di Service layer.

CREATE TABLE price_overrides (
    id                   BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    bookable_type        VARCHAR(10) NOT NULL CHECK (bookable_type IN ('room','service')),
    bookable_id          BIGINT NOT NULL, -- polymorphic, sengaja tanpa FK
    label                VARCHAR(255) NOT NULL, -- mis. "Promo 17 Agustus"
    override_price_idr   INTEGER NOT NULL CHECK (override_price_idr >= 0),
    date_start           DATE, -- null = berlaku sejak sekarang
    date_end             DATE, -- null = tanpa tanggal akhir
    show_strikethrough   BOOLEAN NOT NULL DEFAULT TRUE,
    priority             SMALLINT NOT NULL DEFAULT 0,
    active               BOOLEAN NOT NULL DEFAULT TRUE,
    created_at           TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at           TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX price_overrides_lookup_idx
    ON price_overrides (bookable_type, bookable_id, date_start, date_end);
