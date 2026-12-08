-- ERD.md §4 / BOOKING-FLOW.md §4.3 — log event webhook Xendit, untuk
-- idempotensi (event_id unique — event yang sama tidak diproses dua kali)
-- dan audit. Dihubungkan ke bookings HANYA via external_id/kode (soft
-- link), SENGAJA TANPA foreign key keras — satu invoice bisa kirim
-- beberapa event, dan payload webhook harus tetap tersimpan apa pun status
-- booking terkait.

CREATE TABLE xendit_events (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    event_id      VARCHAR(100) NOT NULL UNIQUE,
    type          VARCHAR(50) NOT NULL, -- mis. invoice.paid, invoice.expired
    payload_json  JSONB NOT NULL, -- payload mentah, untuk audit/debug
    processed_at  TIMESTAMPTZ,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);
