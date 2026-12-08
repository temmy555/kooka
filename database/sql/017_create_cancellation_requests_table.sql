-- ERD.md §4 / ADMIN-PANEL.md §3.2 — permintaan pembatalan dari tamu, BUKAN
-- pembatalan instan. Hanya role Owner yang boleh approve/tolak
-- (ADMIN-PANEL.md §1.2, ditegakkan di level aplikasi/Filament, bukan DB).
-- Approve memicu baris baru di refunds (018).

CREATE TABLE cancellation_requests (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    booking_id    BIGINT NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    reason        TEXT NOT NULL, -- diisi tamu
    requested_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    status        VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected')),
    admin_note    TEXT,
    resolved_by   BIGINT REFERENCES admins(id) ON DELETE SET NULL,
    resolved_at   TIMESTAMPTZ,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);
