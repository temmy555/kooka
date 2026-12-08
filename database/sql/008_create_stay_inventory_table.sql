-- AVAILABILITY.md §3 / ERD.md §3 — ledger allotment kamar per tipe per
-- tanggal, SUMBER KEBENARAN ketersediaan. Anti double-booking memakai
-- guarded UPDATE di Service layer (AVAILABILITY.md §5.1):
--
--   UPDATE stay_inventory
--   SET units_booked = units_booked + :n
--   WHERE room_type_id = :type AND date >= :checkin AND date < :checkout
--     AND (units_total - units_booked) >= :n;
--
-- lalu cek jumlah baris terpengaruh = jumlah malam yang diminta.
-- ON DELETE RESTRICT: tipe kamar dengan riwayat inventaris tidak boleh
-- dihapus — nonaktifkan lewat rooms.active, bukan hapus baris rooms.

CREATE TABLE stay_inventory (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    room_type_id  BIGINT NOT NULL REFERENCES rooms(id) ON DELETE RESTRICT,
    date          DATE NOT NULL,
    units_total   SMALLINT NOT NULL CHECK (units_total >= 0),
    units_booked  SMALLINT NOT NULL DEFAULT 0 CHECK (units_booked >= 0),

    UNIQUE (room_type_id, date)
);
