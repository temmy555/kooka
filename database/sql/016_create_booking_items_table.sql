-- ERD.md §4 — baris kamar/layanan dalam satu booking. bookable_type/
-- bookable_id polymorphic ke rooms/services TANPA foreign key constraint
-- keras (ERD.md prinsip #4). price_idr adalah harga EFEKTIF (sudah
-- memperhitungkan price_overrides bila ada) yang di-SNAPSHOT saat booking
-- dibuat — tidak berubah walau katalog/diskon diedit belakangan.

CREATE TABLE booking_items (
    id             BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    booking_id     BIGINT NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    bookable_type  VARCHAR(10) NOT NULL CHECK (bookable_type IN ('room','service')),
    bookable_id    BIGINT NOT NULL, -- polymorphic, sengaja tanpa FK
    unit           VARCHAR(20) NOT NULL CHECK (unit IN ('night','hour','day','session')),
    qty            SMALLINT NOT NULL CHECK (qty >= 0),
    price_idr      INTEGER NOT NULL CHECK (price_idr >= 0),
    subtotal_idr   INTEGER NOT NULL CHECK (subtotal_idr >= 0),
    -- {checkin, checkout, date, time, hours, days, participants, guests,
    --  nightly_breakdown?} — lihat ERD.md §2 & §4
    schedule_json  JSONB NOT NULL,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at     TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX booking_items_bookable_idx ON booking_items (bookable_type, bookable_id);
