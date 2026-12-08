-- AVAILABILITY.md §3 / ERD.md §3 — blokir manual admin (maintenance, acara
-- privat). blockable_type/blockable_id polymorphic ke rooms/room_units/
-- services TANPA foreign key constraint keras (room_units sendiri masih
-- DITUNDA, lihat ERD.md §2 & §13).

CREATE TABLE blocks (
    id              BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    blockable_type  VARCHAR(20) NOT NULL CHECK (blockable_type IN ('room_type','room_unit','service')),
    blockable_id    BIGINT NOT NULL, -- polymorphic, sengaja tanpa FK
    date_start      DATE NOT NULL,
    date_end        DATE NOT NULL,
    reason          VARCHAR(255) NOT NULL,
    created_by      BIGINT NOT NULL REFERENCES admins(id) ON DELETE RESTRICT,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX blocks_blockable_idx ON blocks (blockable_type, blockable_id);
