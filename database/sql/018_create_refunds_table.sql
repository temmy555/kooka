-- ERD.md §4 (refunds) / BOOKING-FLOW.md §10 — eksekusi refund: method =
-- auto_card (panggil Xendit Refund API otomatis) atau manual_transfer
-- (admin transfer manual di luar sistem, lalu upload proof_file).
-- amount_idr diisi admin saat approve cancellation — angka kebijakan
-- (persentase/jendela waktu) MASIH DITUNDA, lihat memori
-- kooka-refund-deferred; skema ini cuma menampung mekanismenya.

CREATE TABLE refunds (
    id                       BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    booking_id               BIGINT NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    cancellation_request_id  BIGINT REFERENCES cancellation_requests(id) ON DELETE SET NULL,
    amount_idr               INTEGER NOT NULL CHECK (amount_idr >= 0),
    method                   VARCHAR(20) NOT NULL CHECK (method IN ('auto_card','manual_transfer')),
    status                   VARCHAR(15) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','processing','completed','failed')),
    xendit_refund_id         VARCHAR(100), -- diisi kalau method = auto_card
    proof_file               VARCHAR(255), -- diisi kalau method = manual_transfer
    initiated_by             BIGINT NOT NULL REFERENCES admins(id) ON DELETE RESTRICT,
    initiated_at             TIMESTAMPTZ NOT NULL DEFAULT now(),
    completed_at             TIMESTAMPTZ,
    note                     TEXT,
    created_at               TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at               TIMESTAMPTZ NOT NULL DEFAULT now()
);
