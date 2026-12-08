-- ERD.md §2 — layanan/tur. unit menentukan model kapasitas yang dipakai
-- di service_capacity (AVAILABILITY.md §2): night/hour/day/session.

CREATE TABLE services (
    id                BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name_id           VARCHAR(255) NOT NULL,
    name_en           VARCHAR(255) NOT NULL,
    desc_id           TEXT NOT NULL,
    desc_en           TEXT NOT NULL,
    unit              VARCHAR(20) NOT NULL CHECK (unit IN ('night','hour','day','session')),
    price_idr         INTEGER NOT NULL CHECK (price_idr >= 0),
    capacity          SMALLINT NOT NULL CHECK (capacity >= 0),
    duration_minutes  INTEGER CHECK (duration_minutes >= 0),
    images            JSONB,
    active            BOOLEAN NOT NULL DEFAULT TRUE,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at        TIMESTAMPTZ NOT NULL DEFAULT now()
);
