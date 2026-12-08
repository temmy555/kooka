# API Contract — Endpoint Thin-API

> Melengkapi [RENCANA-TEKNIS.md](./RENCANA-TEKNIS.md) §3.2 ("rute API tipis"), [AVAILABILITY.md](./AVAILABILITY.md), [BOOKING-FLOW.md](./BOOKING-FLOW.md), dan skema di [ERD.md](./ERD.md).
> Cakupan: endpoint JSON yang dipanggil dari frontend publik (Blade/Inertia) dan dari Xendit (webhook). **Bukan** API publik pihak ketiga — konsumen satu-satunya adalah frontend KOOKA sendiri, jadi otentikasi memakai sesi/CSRF standar Laravel, bukan OAuth/API key per klien.
> Status: draft untuk disepakati. Tanggal: 4 Juli 2026.

---

## 1. Prinsip Umum

- Prefix: `/api/v1/...` — pakai versi sejak awal supaya perubahan besar di masa depan (mis. saat API publik/mobile app dibuka, lihat RENCANA-TEKNIS.md §9) tidak memecah klien yang sudah ada.
- Format: JSON murni, `Content-Type: application/json`.
- **Rate limiting**: endpoint publik (`availability`, `bookings` submit) dibatasi per-IP (mis. 30 request/menit) untuk mencegah spam hold inventaris (lihat AVAILABILITY.md §6 — hold mengunci stok sungguhan).
- **Error envelope** standar untuk semua endpoint:

```json
{
  "error": {
    "code": "AVAILABILITY_INSUFFICIENT",
    "message": "Kamar tidak tersedia untuk tanggal yang dipilih."
  }
}
```

| HTTP status | Kapan dipakai |
|---|---|
| `200` | Sukses |
| `201` | Resource dibuat (booking baru) |
| `400` | Payload tidak valid (validasi gagal) |
| `404` | Resource tidak ditemukan (mis. kode booking salah) |
| `409` | Konflik state (availability penuh, invoice sudah expired) |
| `422` | Validasi field spesifik gagal (format Laravel default) |
| `429` | Rate limit terlampaui |
| `500` | Error server |

- Semua nominal uang dalam **response** disertai dua bentuk: nominal IDR resmi (integer) + estimasi `display_currency` (lihat BOOKING-FLOW.md §5.2) bila relevan.
- Format `booking_code` mengikuti [ERD.md §4.1](./ERD.md#41-format--generate-bookingscode) — `KOOKA-{YYMMDD}-{5 karakter acak}`, sengaja tidak berurutan supaya tidak bisa ditebak/dienumerasi.

---

## 2. `POST /api/v1/availability/check`

Cek ketersediaan untuk satu atau lebih item **sebelum** tamu submit booking (dipanggil saat tamu menambah item ke cart / mengubah tanggal).

**Request**

```json
{
  "items": [
    {
      "bookable_type": "room",
      "bookable_id": 3,
      "checkin": "2026-08-10",
      "checkout": "2026-08-12",
      "qty": 1
    },
    {
      "bookable_type": "service",
      "bookable_id": 7,
      "date": "2026-08-11",
      "time": "09:00",
      "qty": 2
    }
  ]
}
```

**Response `200`**

```json
{
  "available": true,
  "items": [
    { "bookable_type": "room", "bookable_id": 3, "available": true, "remaining": 2 },
    { "bookable_type": "service", "bookable_id": 7, "available": true, "remaining": 4 }
  ]
}
```

Kalau salah satu item tidak tersedia, `available: false` di level root, dan item terkait punya `available: false` + `remaining` (bisa 0). **Tidak mengunci stok** — murni baca (AVAILABILITY.md §4). Dipanggil berkali-kali saat tamu mengubah cart, jadi harus cepat & tanpa transaksi tulis.

---

## 3. `POST /api/v1/bookings`

Submit booking final — **mengunci inventaris (hold) + membuat invoice Xendit** dalam satu transaksi (lihat BOOKING-FLOW.md §2.1 langkah 5–6, AVAILABILITY.md §8).

**Request**

```json
{
  "guest": {
    "name": "Jane Tan",
    "email": "jane@example.com",
    "phone": "+65 8123 4567",
    "country": "SG"
  },
  "note": "Late check-in sekitar jam 22.00",
  "display_currency": "SGD",
  "items": [
    {
      "bookable_type": "room",
      "bookable_id": 3,
      "checkin": "2026-08-10",
      "checkout": "2026-08-12",
      "qty": 1
    }
  ]
}
```

**Response `201`**

```json
{
  "booking_code": "KOOKA-260704-7H3KX",
  "status": "hold",
  "total_idr": 2450000,
  "display_currency": "SGD",
  "display_total": 214.50,
  "invoice_url": "https://checkout.xendit.co/web/xxxxx",
  "invoice_expires_at": "2026-07-04T13:15:00+07:00"
}
```

**Response `409`** (kalau availability berubah antara cek awal & submit — race condition wajar, lihat AVAILABILITY.md §5):

```json
{
  "error": {
    "code": "AVAILABILITY_INSUFFICIENT",
    "message": "Salah satu item baru saja habis. Silakan pilih tanggal/jumlah lain.",
    "details": [{ "bookable_type": "room", "bookable_id": 3, "remaining": 0 }]
  }
}
```

**Alur di server** (ringkas dari BOOKING-FLOW.md §2.1 & §4.2):
1. Validasi payload.
2. Transaksi DB: guarded UPDATE/`lockForUpdate` per item (AVAILABILITY.md §5.1/§5.2) → kalau semua item berhasil dikunci, buat `bookings` (status `hold`) + `booking_items` (snapshot harga saat ini dari katalog).
3. Panggil Xendit Invoices API (`amount`, `currency: IDR`, `invoice_duration` = masa hold).
4. Simpan `xendit_invoice_id`, `invoice_expires_at`.
5. Commit transaksi, kembalikan `invoice_url` ke klien untuk redirect.

---

## 4. `POST /api/v1/bookings/lookup` (Kelola Pesanan)

Tamu mencari booking-nya via kode + email (BOOKING-FLOW.md §2.1 langkah 12). **Sengaja POST, bukan GET**, supaya kode+email tidak tercatat di access log/URL history sebagai query string.

**Request**

```json
{ "code": "KOOKA-260704-7H3KX", "email": "jane@example.com" }
```

**Response `200`**

```json
{
  "booking_code": "KOOKA-260704-7H3KX",
  "status": "paid",
  "guest_name": "Jane Tan",
  "items": [
    { "name": "One Bed Villa", "checkin": "2026-08-10", "checkout": "2026-08-12", "qty": 1, "subtotal_idr": 2200000 }
  ],
  "total_idr": 2450000,
  "display_currency": "SGD",
  "display_total": 214.50,
  "can_request_cancellation": true
}
```

**Response `404`** — kode **atau** email tidak cocok (jangan bedakan pesan error antara "kode salah" vs "email salah", untuk mencegah enumerasi kode booking oleh pihak tidak berwenang):

```json
{ "error": { "code": "BOOKING_NOT_FOUND", "message": "Kode booking atau email tidak cocok." } }
```

`can_request_cancellation`: `false` kalau status sudah `checked_out`/`cancelled`/ada `cancel_requested` aktif — dipakai frontend untuk sembunyikan tombol.

**Rate limit lebih ketat** di endpoint ini (mis. 10 percobaan/menit per IP) — ini titik paling rawan brute-force menebak kombinasi kode+email.

---

## 5. `POST /api/v1/bookings/{code}/cancel-request`

Tamu mengajukan **permintaan** pembatalan (bukan pembatalan instan — lihat BOOKING-FLOW.md §3, memori `kooka-refund-deferred`).

**Request**

```json
{ "email": "jane@example.com", "reason": "Rencana perjalanan berubah" }
```

**Response `200`**

```json
{ "status": "cancel_requested", "message": "Permintaan pembatalan diterima, admin akan meninjau dalam 1x24 jam." }
```

Server: verifikasi email cocok dengan booking (sama seperti §4) → buat baris `cancellation_requests` (status `pending`) → booking.status tetap seperti sebelumnya sampai admin memutuskan (tidak otomatis berubah ke `cancel_requested` di booking utama — status booking berubah hanya saat admin approve, per ADMIN-PANEL.md §3.2). *(Catatan: perlu disepakati apakah `bookings.status` ikut berubah jadi `cancel_requested` saat request dibuat, atau baru berubah saat disetujui — lihat §7 poin 1.)*

**Response `409`** kalau sudah ada `cancellation_requests` aktif (`status: pending`) untuk booking yang sama — cegah duplikat request.

---

## 6. `POST /api/webhooks/xendit`

Diterima dari Xendit, bukan dari frontend. Detail lengkap di BOOKING-FLOW.md §4.3–4.4; ringkasan kontrak:

**Header wajib:** `x-callback-token` — diverifikasi terhadap token yang dikonfigurasi di dashboard Xendit, request ditolak `401` kalau tidak cocok.

**Request** (contoh payload `invoice.paid`, field mengikuti format Xendit):

```json
{
  "id": "xendit-event-id-abc123",
  "event": "invoice.paid",
  "external_id": "KOOKA-260704-7H3KX",
  "status": "PAID",
  "paid_amount": 2450000,
  "payment_method": "QRIS"
}
```

**Response**
- `200` — event diterima & diproses (atau sudah pernah diproses sebelumnya → tetap `200`, idempoten, jangan diproses ulang).
- **Non-2xx** — hanya jika terjadi error internal (DB down, dsb.), supaya Xendit retry otomatis. **Jangan** balas non-2xx untuk kasus bisnis biasa (mis. booking sudah expired) — itu tetap `200` dengan log internal, karena bukan salah Xendit.

**Endpoint ini tidak dipanggil frontend** — didaftarkan terpisah di route list, **dikecualikan dari CSRF middleware** (Laravel default group `web` butuh pengecualian eksplisit untuk webhook eksternal), tapi tetap di-rate-limit lebih longgar (Xendit bisa retry beberapa kali).

---

## 7. Yang Masih Perlu Diputuskan

1. Saat tamu submit `cancel-request` (§5): apakah `bookings.status` langsung ikut berubah ke `cancel_requested` (supaya tamu & admin sama-sama lihat status "menunggu"), atau status booking tetap `paid` sampai admin memutuskan dan hanya `cancellation_requests.status` yang bergerak? Ini memengaruhi tampilan status di halaman Kelola Pesanan.
2. Apakah `POST /api/v1/availability/check` perlu **cache pendek** (mis. 5–10 detik) di sisi server untuk kombinasi tanggal yang sama, mengingat dipanggil berkali-kali saat tamu mengetik ulang tanggal.
3. Format kode error (`error.code`) — daftar kode lengkap perlu disusun bersamaan dengan implementasi (dokumen ini baru mencontohkan beberapa, belum exhaustive).

---

*Dokumen ini fokus pada kontrak request/response endpoint yang dipakai frontend↔backend↔Xendit. Aksi-aksi di panel admin (Filament) tidak melalui API ini — Filament memanggil Service layer langsung di dalam proses yang sama (arsitektur modular monolith, RENCANA-TEKNIS.md §3.1), jadi tidak perlu endpoint HTTP terpisah untuk admin.*
