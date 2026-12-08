-- ERD.md §2 — tipe kamar. price_idr = harga dasar per malam, dipakai kalau
-- tidak ada price_overrides aktif (007). active = soft-disable, jangan hard
-- delete supaya riwayat booking tidak kehilangan referensi katalog.

CREATE TABLE rooms (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    type        VARCHAR(100) NOT NULL UNIQUE, -- slug internal, mis. one_bed_villa
    name_id     VARCHAR(255) NOT NULL,
    name_en     VARCHAR(255) NOT NULL,
    desc_id     TEXT NOT NULL,
    desc_en     TEXT NOT NULL,
    price_idr   INTEGER NOT NULL CHECK (price_idr >= 0),
    capacity    SMALLINT NOT NULL CHECK (capacity >= 0),
    beds        SMALLINT NOT NULL CHECK (beds >= 0),
    images      JSONB,
    active      BOOLEAN NOT NULL DEFAULT TRUE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);
