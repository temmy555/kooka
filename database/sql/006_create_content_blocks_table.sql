-- ERD.md §8 — CMS landing page (teks + gambar bisa diedit admin). Sesuai
-- ERD.md hanya ada updated_at (bukan created_at) — konten dianggap "selalu
-- ada baris default", tinggal ditimpa admin, bukan dibuat/dihapus berulang.

CREATE TABLE content_blocks (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    page        VARCHAR(100) NOT NULL, -- mis. home, about, contact
    block_key   VARCHAR(100) NOT NULL, -- mis. hero_title, hero_image
    type        VARCHAR(10) NOT NULL CHECK (type IN ('text','richtext','image')),
    value_id    TEXT,
    value_en    TEXT,
    image_path  VARCHAR(255),
    sort_order  SMALLINT NOT NULL DEFAULT 0,
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now(),

    UNIQUE (page, block_key)
);
