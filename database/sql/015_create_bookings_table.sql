-- ERD.md §4 — pesanan tamu. code format KOOKA-{YYMMDD}-{5 karakter acak}
-- (ERD.md §4.1), digenerate & dicek unik di Service layer, bukan di sini.
-- status mengikuti state machine BOOKING-FLOW.md §3. display_* adalah
-- SNAPSHOT estimasi mata uang tamu saat checkout (BOOKING-FLOW.md §5.2) —
-- bukan tagihan resmi, yang resmi selalu subtotal_idr/tax_idr/total_idr.

CREATE TABLE bookings (
    id                  BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    code                VARCHAR(30) NOT NULL UNIQUE,
    guest_name          VARCHAR(255) NOT NULL,
    guest_email         VARCHAR(255) NOT NULL,
    guest_phone         VARCHAR(30) NOT NULL,
    guest_country       VARCHAR(2), -- ISO country code
    note                TEXT,
    status              VARCHAR(20) NOT NULL DEFAULT 'hold' CHECK (status IN (
                            'hold','paid','confirmed','checked_in','checked_out',
                            'expired','cancel_requested','cancelled','refunded','partially_refunded'
                        )),
    subtotal_idr        INTEGER NOT NULL CHECK (subtotal_idr >= 0),
    tax_idr             INTEGER NOT NULL CHECK (tax_idr >= 0),
    total_idr           INTEGER NOT NULL CHECK (total_idr >= 0),
    display_currency    VARCHAR(3),
    display_rate        NUMERIC(14,4),
    display_total       NUMERIC(14,2),
    payment_method      VARCHAR(50),
    xendit_invoice_id   VARCHAR(100),
    invoice_expires_at  TIMESTAMPTZ,
    paid_at             TIMESTAMPTZ,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at          TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX bookings_guest_email_idx ON bookings (guest_email);
CREATE INDEX bookings_xendit_invoice_id_idx ON bookings (xendit_invoice_id);
-- dipasangkan dengan guest_email untuk lookup halaman Kelola Pesanan (API-CONTRACT.md §4)
CREATE INDEX bookings_code_guest_email_idx ON bookings (code, guest_email);
