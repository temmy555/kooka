# Skema Availability & Anti Double-Booking — KOOKA Residence

> Lampiran teknis dari [RENCANA-TEKNIS.md](./RENCANA-TEKNIS.md).
> Fokus: bagaimana ketersediaan dihitung dan bagaimana mencegah dua pesanan merebut slot yang sama.

---

## 1. Tujuan & Tantangan

- **Tidak boleh oversold**: satu unit kamar / kapasitas layanan tidak boleh terjual melebihi yang tersedia.
- **Aman saat konkuren**: dua tamu menekan "Bayar" pada detik yang sama untuk slot terakhir → hanya satu yang berhasil.
- **Tahan terhadap pembayaran yang menggantung**: slot tidak boleh "terkunci selamanya" jika tamu tidak menyelesaikan pembayaran.
- **Mendukung beragam unit**: kamar (per malam), layanan per jam, per hari, dan tur per sesi punya model ketersediaan berbeda.

---

## 2. Model Inventaris per Jenis Unit

KOOKA punya beberapa pola, jadi availability **tidak satu rumus**:

| Jenis | Contoh item | Model ketersediaan |
|---|---|---|
| **Stay (per malam)** | One Bed Villa (8 unit), Two Bed Villa (3 unit), Mezzanine (4 unit) | **Inventaris per tipe per tanggal** (allotment), interval malam *half-open* |
| **Per jam** | Executive, Children Play & Gym, Training | **Kapasitas per slot waktu** (per tanggal + jam) |
| **Per hari** | Family Stay Experience | **Kapasitas per tanggal** |
| **Per sesi** | Tur Surabaya (durasi tetap 3 jam, kapasitas ≤12) | **Kapasitas per sesi** (per tanggal/jadwal) |

### 2.1 Stay: tipe vs unit fisik

Banyak "tipe" memiliki beberapa unit fisik (mis. One Bed Villa 1–8). Dua pendekatan:

- **Allotment (disarankan untuk availability)**: simpan *jumlah unit tersedia* per tipe per malam. Tidak menentukan unit spesifik saat booking → menghindari fragmentasi & paling sederhana untuk anti-oversold.
- **Per-unit (opsional saat konfirmasi)**: tetapkan unit fisik tertentu (untuk papan kalender admin / housekeeping). Bisa di-assign belakangan oleh admin.

**Rekomendasi: hybrid** — cek & jaga ketersediaan pakai *allotment counter*; penetapan unit fisik (opsional) dilakukan saat konfirmasi/check-in oleh admin.

### 2.2 Interval malam *half-open* `[checkin, checkout)`

Malam yang ditempati = dari tanggal check-in **hingga sebelum** check-out. Tamu A check-out tanggal 12 dan tamu B check-in tanggal 12 **tidak bentrok** (hari turnover).

Uji tumpang tindih dua pesanan:
```
A.checkin < B.checkout  AND  B.checkin < A.checkout
```

---

## 3. Skema Tabel Availability

```sql
-- Ledger ketersediaan kamar per tipe per tanggal (sumber kebenaran)
stay_inventory (
  id, room_type_id, date,            -- satu baris per tipe per tanggal
  units_total   INT,                 -- total unit (bisa dikurangi saat maintenance)
  units_booked  INT DEFAULT 0,       -- terisi (hold + paid)
  UNIQUE (room_type_id, date)
)

-- Kapasitas layanan per slot (jam / hari / sesi)
service_capacity (
  id, service_id, date,
  slot_start TIME NULL,              -- NULL utk per-hari; terisi utk per-jam/sesi
  capacity_total INT,
  capacity_booked INT DEFAULT 0,
  UNIQUE (service_id, date, slot_start)
)

-- Blokir manual oleh admin (maintenance, acara privat)
blocks (
  id, blockable_type, blockable_id,  -- room_type / unit / service
  date_start, date_end, reason
)

-- (opsional) penetapan unit fisik utk papan kalender admin
stay_assignments (
  id, booking_item_id, room_unit_id,
  checkin DATE, checkout DATE, status
)
```

> Baris inventaris/kapasitas bisa **dibuat malas (lazy)**: kalau baris tanggal belum ada, anggap `units_total = default tipe`, lalu buat saat transaksi pertama.

---

## 4. Logika Cek Ketersediaan

**Stay** — tersedia bila **setiap malam** dalam rentang punya sisa:
```sql
SELECT date, units_total - units_booked AS remaining
FROM stay_inventory
WHERE room_type_id = :type
  AND date >= :checkin AND date < :checkout;   -- half-open
-- tersedia jika semua baris remaining >= jumlah_unit_diminta
-- (dan tidak ada di tabel blocks)
```

**Layanan per jam** — slot yang diminta `[mulai, mulai+durasi)` tidak melebihi kapasitas. Untuk kapasitas (bukan unit tunggal), pakai penghitung `capacity_booked + qty <= capacity_total` pada slot terkait.

---

## 5. Anti Double-Booking (kunci utama)

Masalah inti: **race condition** pada slot terakhir. Tiga strategi, dari yang paling pas untuk stack kita (Laravel + PostgreSQL):

### 5.1 Transaksi + *Guarded UPDATE* (rekomendasi untuk model counter)

Kurangi stok hanya jika syarat masih terpenuhi, dalam satu pernyataan atomik:
```sql
UPDATE stay_inventory
SET units_booked = units_booked + :n
WHERE room_type_id = :type
  AND date >= :checkin AND date < :checkout
  AND (units_total - units_booked) >= :n;
```
Lalu **cek jumlah baris terpengaruh = jumlah malam**. Jika kurang → ada malam yang penuh → **ROLLBACK**.

Di PostgreSQL (READ COMMITTED), `UPDATE` mengambil row-lock dan **mengevaluasi ulang** kondisi `WHERE` terhadap versi baris terbaru setelah transaksi lain commit — jadi dua transaksi konkuren tidak bisa sama-sama lolos. Aman tanpa lock manual.

### 5.2 *Pessimistic lock* eksplisit (Laravel `lockForUpdate`)

Bila perlu logika lebih kompleks sebelum memutuskan:
```php
DB::transaction(function () {
    $rows = StayInventory::where('room_type_id', $type)
        ->whereBetween('date', [$checkin, $checkoutMinus1])
        ->lockForUpdate()->get();          // SELECT ... FOR UPDATE

    foreach ($rows as $r) {
        if ($r->units_total - $r->units_booked < $n) abort(409); // penuh
    }
    foreach ($rows as $r) { $r->increment('units_booked', $n); }
    // buat booking + booking_items di transaksi yang sama
});
```
Transaksi konkuren pada tanggal yang sama akan **antre**, bukan bertabrakan.

### 5.3 *Exclusion constraint* PostgreSQL (penjaga level-DB untuk model per-unit)

Bila menetapkan unit fisik, biarkan **database sendiri menolak** rentang yang tumpang tindih:
```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;

ALTER TABLE stay_assignments
ADD CONSTRAINT no_overlap_per_unit
EXCLUDE USING gist (
  room_unit_id              WITH =,
  daterange(checkin, checkout, '[)') WITH &&
) WHERE (status <> 'cancelled');
```
Ini jaring pengaman terkuat: walau ada bug di aplikasi, DB tetap mencegah dua pesanan menempati unit yang sama di tanggal bertumpang tindih.

**Rekomendasi:** gunakan **§5.1/§5.2 (counter + transaksi)** sebagai mekanisme utama untuk allotment, dan **§5.3** sebagai jaring pengaman bila penetapan unit fisik diaktifkan.

---

## 6. Hold Sementara Saat Checkout

Agar slot tidak oversold sementara tamu menyelesaikan pembayaran, **kurangi stok sejak "hold"**, bukan saat lunas:

1. Saat tamu lanjut ke pembayaran → buat `booking` status **`hold`** + `expires_at` (mis. **15–30 menit**, samakan dengan masa berlaku invoice Xendit). Inventaris di-decrement.
2. **Webhook Xendit "lunas"** → status `hold` → **`paid`** (stok tetap terpakai).
3. **Kedaluwarsa tanpa bayar** → job terjadwal mengubah `hold` → **`expired`** dan **mengembalikan** stok (`units_booked -= n`).

```
Job tiap 1 menit:
  UPDATE bookings SET status='expired'
  WHERE status='hold' AND expires_at < now();
  -- lalu kembalikan inventory utk booking_items terkait
```

---

## 7. Siklus Hidup Inventaris vs Status Booking

```
            buat hold (decrement)            bayar (webhook)
   [cart] ───────────────────▶ [hold] ──────────────────▶ [paid/confirmed]
                                 │  ▲                          │
            kedaluwarsa /        │  │ tetap terpakai           │ cancel (kembalikan stok)
            cancel (increment)   ▼  │                          ▼
                              [expired]                   [cancelled]
```

- **Decrement** stok: saat masuk `hold`.
- **Increment** (kembalikan) stok: saat `expired` atau `cancelled`.
- Tetap terpakai: `hold` → `paid`.

---

## 8. Keranjang Multi-Item = Satu Transaksi Atomik

Satu pesanan bisa berisi kamar **dan** tur. Reservasi harus **semua-atau-tidak**:
- Kunci/decrement **semua** baris inventaris yang relevan dalam **satu transaksi DB**.
- Jika salah satu item gagal (penuh) → **ROLLBACK seluruhnya**; booking tidak terbentuk.
- Akuisisi lock dengan **urutan konsisten** (mis. urut by date/id) untuk menghindari *deadlock*.

---

## 9. Edge Cases & Catatan

- **Hari turnover**: pakai interval *half-open* `[checkin, checkout)` — checkout & checkin di tanggal sama tidak bentrok.
- **Webhook idempoten**: simpan `event_id` Xendit; abaikan duplikat; transisi `hold→paid` hanya sekali.
- **Zona waktu**: tanggal malam disimpan sebagai `DATE`; jam layanan dalam **WIB (Asia/Jakarta)** secara eksplisit.
- **Blokir admin**: tanggal yang diblok (maintenance) dihitung sebagai tidak tersedia (cek tabel `blocks` atau kurangi `units_total`).
- **Lazy init**: baris inventaris dibuat saat pertama dibutuhkan, memakai default tipe.
- **Aturan opsional**: min/max malam menginap, lead time minimal, cut-off jam untuk tur.
- **Sinkron channel (nanti)**: bila integrasi Booking.com/Airbnb, ledger `stay_inventory` jadi titik tunggal untuk push/pull allotment.

---

## 10. Ringkasan Rekomendasi

1. **Allotment counter** (`stay_inventory` / `service_capacity`) sebagai sumber kebenaran ketersediaan.
2. Anti double-booking via **transaksi + guarded UPDATE / `lockForUpdate`**; tambahkan **exclusion constraint** PostgreSQL sebagai jaring pengaman bila menetapkan unit fisik.
3. **Hold + expiry** (15–30 mnt) selaras dengan masa berlaku invoice Xendit; stok di-decrement sejak hold.
4. Keranjang multi-item diproses **atomik** dalam satu transaksi.
5. Interval malam **half-open**, zona waktu **WIB**, webhook **idempoten**.
