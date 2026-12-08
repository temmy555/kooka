-- ERD.md §2 — menu makanan, murni informasi, TIDAK terhubung ke sistem
-- booking/pembayaran sama sekali.

CREATE TABLE menu_items (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    category    VARCHAR(100) NOT NULL, -- mis. main, dessert
    name_id     VARCHAR(255) NOT NULL,
    name_en     VARCHAR(255) NOT NULL,
    desc_id     TEXT NOT NULL,
    desc_en     TEXT NOT NULL,
    price_idr   INTEGER NOT NULL CHECK (price_idr >= 0),
    variants    JSONB, -- mis. varian ukuran/topping
    tags        JSONB, -- mis. ["vegetarian"]
    image       VARCHAR(255),
    active      BOOLEAN NOT NULL DEFAULT TRUE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);
