# Skema Database Konsolidasi (ERD)

> Menggabungkan skema yang sebelumnya terpecah di [RENCANA-TEKNIS.md](./RENCANA-TEKNIS.md) §4, [AVAILABILITY.md](./AVAILABILITY.md) §3, [BOOKING-FLOW.md](./BOOKING-FLOW.md) §4.2/§6, dan [ADMIN-PANEL.md](./ADMIN-PANEL.md) §3 menjadi **satu referensi resmi** untuk menulis migration Laravel.
> **Revisi 4 Juli 2026 (v2):** menambahkan modul operasional yang sebelumnya di luar cakupan — harga dinamis (diskon/hari libur), pengeluaran & pembelian, inventory, jadwal cleaning, CMS landing page — serta mendesain penuh tabel `refunds` (sebelumnya placeholder) dan hak akses multi-role. Lihat §13 untuk ringkasan keputusan revisi ini.
> Status: draft untuk disepakati.

---

## 1. Diagram Relasi (logis)

```
rooms (tipe kamar) ──┬──< room_units (unit fisik) — DITUNDA, lihat §2 & §13
                      │
                      ├──< stay_inventory (allotment per tanggal)
                      │
                      ├──< price_overrides (diskon coret / harga libur, polymorphic)
                      │
                      └──< cleaning_tasks (per tipe kamar, trigger checkout/manual)
                      │
services (layanan/tur)├──< service_capacity (kapasitas per tanggal/slot)
                      ├──< price_overrides (sama tabel, polymorphic)
                      │
menu_items (berdiri sendiri, tidak terhubung ke booking)

bookings ──< booking_items >── (polymorphic: rooms ATAU services)
   │              │                                  │
   │              └──< stay_assignments >── room_units  └──< cleaning_tasks.booking_item_id (nullable)
   │
   ├──< cancellation_requests >── admins (resolved_by)
   │         │
   │         └──< refunds >── admins (initiated_by)
   │
   └──< xendit_events (via xendit_invoice_id / external_id, tidak FK langsung)

blocks (polymorphic: rooms / room_units / services) — berdiri sendiri, dicek saat availability

expenses ──< admins (recorded_by)
purchases ──< admins (recorded_by), ──> inventory_items (tag opsional, otomatis nambah stok saat create — revisi 6 Jul 2026, lihat §5)
inventory_items ──< inventory_transactions >── admins (recorded_by)

content_blocks — berdiri sendiri, keyed by (page, block_key)

admins ──< cancellation_requests.resolved_by, refunds.initiated_by, activity_log (causer)
admins ──< roles/permissions (paket spatie/laravel-permission, lihat §9)

settings — tabel key-value berdiri sendiri (pajak, markup kurs, metode bayar aktif)
```

---

## 2. Tabel Katalog & Harga

### `rooms` (tipe kamar)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `type` | string, unique | slug internal, mis. `one_bed_villa` |
| `name_id`, `name_en` | string | |
| `desc_id`, `desc_en` | text | |
| `price_idr` | integer | harga dasar per malam (bukan sen) — dipakai kalau tidak ada `price_overrides` aktif |
| `capacity` | smallint | jumlah tamu maks |
| `beds` | smallint | |
| `images` | json | array path/URL |
| `active` | boolean, default true | soft-disable, jangan hapus data historis |
| `created_at`, `updated_at` | timestamp | |

### `room_units` (unit fisik) — **DITUNDA**

> **Keputusan (4 Juli 2026, dikonfirmasi ulang saat pembahasan cleaning):** tabel ini **tidak dibangun di fase awal**. Anti-overbooking sudah terjamin lewat `stay_inventory` (allotment counter), dan jadwal cleaning sudah diputuskan cukup **per tipe kamar** (§7) sehingga tidak butuh unit fisik individual. Dibangun nanti hanya kalau owner benar-benar butuh papan housekeeping/assign unit per-fisik.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `room_type_id` | bigint FK → `rooms.id` | |
| `unit_label` | string | mis. `"One Bed Villa #3"` |
| `active` | boolean, default true | |

Index: `UNIQUE(room_type_id, unit_label)`

### `services` (layanan/tur)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `name_id`, `name_en` | string | |
| `desc_id`, `desc_en` | text | |
| `unit` | enum: `night`,`hour`,`day`,`session` | menentukan model kapasitas yang dipakai (AVAILABILITY.md §2) |
| `price_idr` | integer | harga dasar per satuan `unit` |
| `capacity` | smallint | kapasitas per slot/hari/sesi |
| `duration_minutes` | integer, nullable | relevan untuk `session`/`hour` |
| `images` | json | |
| `active` | boolean, default true | |
| `created_at`, `updated_at` | timestamp | |

### `menu_items`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `category` | string | mis. `main`, `dessert` |
| `name_id`, `name_en` | string | |
| `desc_id`, `desc_en` | text | |
| `price_idr` | integer | |
| `variants` | json, nullable | mis. varian ukuran/topping |
| `tags` | json, nullable | mis. `["vegetarian"]` |
| `image` | string, nullable | |
| `active` | boolean, default true | |

> Menu makanan **tidak** terhubung ke sistem booking/pembayaran — murni informasi.

### `price_overrides` (BARU — diskon coret & harga tanggal merah/libur)

Satu tabel untuk **dua kebutuhan sekaligus**: promo diskon (harga lebih murah dari dasar, ditampilkan dengan harga asli dicoret) dan harga peak/hari libur (harga lebih mahal dari dasar). Keduanya secara struktur sama — "harga dasar diganti nilai lain untuk periode tertentu" — bedanya hanya nilai (lebih rendah vs lebih tinggi) dan apakah ditampilkan dicoret.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `bookable_type` | enum: `room`,`service` | polymorphic, sama pola dengan `booking_items` |
| `bookable_id` | bigint | → `rooms.id` atau `services.id` |
| `label` | string | nama promo/alasan, mis. `"Promo 17 Agustus"`, `"Harga Libur Nasional"` — bisa ditampilkan ke tamu |
| `override_price_idr` | integer | harga yang berlaku selama periode ini (boleh lebih rendah **atau** lebih tinggi dari `price_idr` dasar) |
| `date_start` | date, nullable | `null` = berlaku sejak sekarang |
| `date_end` | date, nullable | `null` = tidak ada tanggal akhir, aktif sampai admin nonaktifkan manual (`active=false`) |
| `show_strikethrough` | boolean, default true | tampilkan harga dasar dicoret di UI — biasanya `true` untuk promo, admin bisa set `false` untuk kasus yang tidak perlu ditonjolkan sebagai "diskon" (mis. kenaikan harga libur) |
| `priority` | smallint, default 0 | kalau ada >1 override aktif tumpang tindih untuk item yang sama, yang `priority` tertinggi menang (mencegah ambigu) |
| `active` | boolean, default true | |
| `created_at`, `updated_at` | timestamp | |

Index: `(bookable_type, bookable_id, date_start, date_end)` untuk query "harga efektif tanggal X".

**Catatan penting — booking multi-malam yang menyeberangi tanggal promo/libur:** kalau seorang tamu menginap 3 malam dan hanya 1 malam yang kena `price_overrides` (mis. malam tahun baru), harga **dihitung per malam**, bukan dipukul rata satu tarif untuk seluruh masa inap. `booking_items.subtotal_idr` tetap satu angka gabungan (snapshot total), tapi rincian per malam sebaiknya disimpan di `schedule_json` (mis. tambahkan `nightly_breakdown: [{date, price_idr}, ...]`) supaya tamu bisa melihat rincian di invoice/email, bukan hanya total buram.

---

## 3. Tabel Ketersediaan (detail lengkap di AVAILABILITY.md)

### `stay_inventory`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `room_type_id` | bigint FK → `rooms.id` | |
| `date` | date | |
| `units_total` | smallint | default dari `rooms` kalau baris belum ada (lazy init) |
| `units_booked` | smallint, default 0 | |

Index: `UNIQUE(room_type_id, date)`

### `service_capacity`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `service_id` | bigint FK → `services.id` | |
| `date` | date | |
| `slot_start` | time, nullable | null untuk unit `day` |
| `capacity_total` | smallint | |
| `capacity_booked` | smallint, default 0 | |

Index: `UNIQUE(service_id, date, slot_start)`

### `blocks` (blokir manual admin)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `blockable_type` | enum: `room_type`,`room_unit`,`service` | |
| `blockable_id` | bigint | polymorphic, tanpa FK constraint |
| `date_start`, `date_end` | date | |
| `reason` | string | |
| `created_by` | bigint FK → `admins.id` | |

### `stay_assignments` (opsional, penetapan unit fisik) — **DITUNDA bersama `room_units`, lihat §2**

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `booking_item_id` | bigint FK → `booking_items.id` | |
| `room_unit_id` | bigint FK → `room_units.id` | |
| `checkin`, `checkout` | date | |
| `status` | enum: `assigned`,`checked_in`,`checked_out`,`cancelled` | |

Exclusion constraint PostgreSQL (anti-overlap per unit fisik) — lihat AVAILABILITY.md §5.3.

---

## 4. Tabel Booking & Pembayaran

### `bookings`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `code` | string, unique | format `KOOKA-{YYMMDD}-{5 karakter acak}`, mis. `KOOKA-260704-7H3KX` — lihat §4.1 |
| `guest_name` | string | |
| `guest_email` | string, indexed | dipasangkan dengan `code` untuk lookup Kelola Pesanan |
| `guest_phone` | string | |
| `guest_country` | string, nullable | ISO country code |
| `note` | text, nullable | |
| `status` | enum: `hold`,`paid`,`confirmed`,`checked_in`,`checked_out`,`expired`,`cancel_requested`,`cancelled`,`refunded`,`partially_refunded` | lihat BOOKING-FLOW.md §3 untuk state machine; `refunded`/`partially_refunded` sekarang aktif dipakai (modul refund sudah didesain, §4.4) |
| `subtotal_idr`, `tax_idr`, `total_idr` | integer | dalam rupiah, sumber kebenaran tagihan |
| `display_currency` | string, nullable | mis. `USD` — snapshot pilihan tamu saat checkout |
| `display_rate` | decimal, nullable | kurs snapshot saat itu |
| `display_total` | decimal, nullable | estimasi total, informatif saja |
| `payment_method` | string, nullable | diisi setelah tamu memilih di halaman Xendit — dipakai untuk menentukan jalur refund (§4.4) |
| `xendit_invoice_id` | string, nullable, indexed | |
| `invoice_expires_at` | timestamp, nullable | |
| `paid_at` | timestamp, nullable | |
| `created_at`, `updated_at` | timestamp | |

Index: `UNIQUE(code)`, index pada `(code, guest_email)`, index pada `xendit_invoice_id`.

### 4.1 Format & generate `bookings.code`

**Format:** `KOOKA-{YYMMDD}-{5 karakter acak}` — `YYMMDD` tanggal booking dibuat, 5 karakter acak dari alfabet 32 simbol (A–Z, 2–9, tanpa `0/O/1/I/L`). Contoh: `KOOKA-260704-7H3KX`. Alasan (bukan nomor urut) dan penanganan collision: lihat revisi sebelumnya — ringkasnya, nomor urut bisa ditebak & membocorkan volume booking; kombinasi tanggal+acak (32⁵ ≈ 33,5 juta/hari) menghindari itu. Generate → cek `UNIQUE(code)` → retry maks 5x kalau bentrok.

### `booking_items`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `booking_id` | bigint FK → `bookings.id` | |
| `bookable_type` | enum: `room`,`service` | |
| `bookable_id` | bigint | polymorphic → `rooms.id` atau `services.id` |
| `unit` | enum: `night`,`hour`,`day`,`session` | disalin dari katalog saat booking dibuat |
| `qty` | smallint | |
| `price_idr` | integer | harga **efektif** per satuan saat booking dibuat — sudah memperhitungkan `price_overrides` yang aktif (§2), snapshot bukan referensi live |
| `subtotal_idr` | integer | |
| `schedule_json` | json | `{checkin, checkout, date, time, hours, days, participants, guests, nightly_breakdown?}` — `nightly_breakdown` opsional untuk transparansi harga per malam kalau ada override yang hanya berlaku sebagian malam (§2) |

### `xendit_events` (idempotensi webhook)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `event_id` | string, unique | |
| `type` | string | |
| `payload_json` | json | |
| `processed_at` | timestamp, nullable | |

### `cancellation_requests`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `booking_id` | bigint FK → `bookings.id` | |
| `reason` | text | diisi tamu |
| `requested_at` | timestamp | |
| `status` | enum: `pending`,`approved`,`rejected` | |
| `admin_note` | text, nullable | |
| `resolved_by` | bigint FK → `admins.id`, nullable | |
| `resolved_at` | timestamp, nullable | |

### `refunds` (BARU — sebelumnya placeholder, sekarang didesain penuh)

> **Keputusan (4 Juli 2026):** mekanisme eksekusi refund **tidak lagi ditunda sepenuhnya** — pemilik sudah memberi arahan konkret: pembatalan tetap butuh persetujuan admin (bukan otomatis), lalu pengembalian dana mengikuti metode bayar asal: **otomatis** lewat Xendit Refund API untuk kartu kredit/debit, **manual transfer** untuk VA/QRIS/e-wallet. Yang **masih ditunda**: kebijakan angka (berapa persen refund, jendela waktu H- berapa hari) — lihat memori `kooka-refund-deferred`. Tabel ini mendukung eksekusinya, bukan menentukan kebijakannya.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `booking_id` | bigint FK → `bookings.id` | |
| `cancellation_request_id` | bigint FK → `cancellation_requests.id`, nullable | request yang memicu refund ini |
| `amount_idr` | integer | jumlah dikembalikan — diisi admin saat approve, mengikuti kebijakan yang berlaku (sementara: default total penuh sampai kebijakan persentase final disepakati) |
| `method` | enum: `auto_card`,`manual_transfer` | ditentukan otomatis dari `bookings.payment_method` |
| `status` | enum: `pending`,`processing`,`completed`,`failed` | |
| `xendit_refund_id` | string, nullable | diisi kalau `method = auto_card` |
| `proof_file` | string, nullable | bukti transfer manual, diisi admin kalau `method = manual_transfer` |
| `initiated_by` | bigint FK → `admins.id` | admin yang approve cancellation & memicu refund |
| `initiated_at` | timestamp | |
| `completed_at` | timestamp, nullable | |
| `note` | text, nullable | |

**Alur eksekusi:**
1. Admin approve `cancellation_requests` (status → `approved`).
2. Service layer membuat baris `refunds` (`status = pending`), menentukan `method`: kartu → `auto_card`; QRIS/VA/e-wallet → `manual_transfer`.
3. **Jalur `auto_card`**: sistem memanggil Xendit Refund API otomatis → simpan `xendit_refund_id` → status `processing` → `completed`/`failed` mengikuti respons/webhook Xendit.
4. **Jalur `manual_transfer`**: status tetap `pending` di sistem; admin melakukan transfer manual **di luar sistem** (bank/e-wallet), lalu kembali ke Filament untuk upload `proof_file` dan mengubah status jadi `completed` secara manual.
5. `bookings.status` → `refunded`/`partially_refunded` setelah `refunds.status = completed`.

> **Claude tidak mengeksekusi transfer uang** — hanya mendesain alur & kode. Eksekusi transfer manual selalu dilakukan admin/pemilik sendiri di luar sistem.

---

## 5. Tabel Operasional (Pengeluaran & Pembelian) — BARU

Pencatatan sederhana (bukan sistem akuntansi penuh) — form input manual, dipakai untuk laporan.

### `expenses`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `category` | string | mis. `"Listrik"`, `"Gaji"`, `"Maintenance"` |
| `description` | string | |
| `amount_idr` | integer | |
| `date` | date | |
| `proof_file` | string, nullable | bukti/struk |
| `recorded_by` | bigint FK → `admins.id` | |
| `created_at` | timestamp | |

### `purchases`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `item_name` | string | |
| `supplier` | string, nullable | |
| `qty` | decimal | |
| `unit` | string | mis. `"pcs"`, `"kg"`, `"liter"` |
| `unit_cost_idr` | integer | |
| `total_idr` | integer | |
| `date` | date | |
| `inventory_item_id` | bigint FK → `inventory_items.id`, nullable | **tag opsional saja** untuk pelaporan silang — lihat catatan |
| `proof_file` | string, nullable | |
| `recorded_by` | bigint FK → `admins.id` | |

> **Keputusan (4 Juli 2026):** tier "pencatatan sederhana" dipilih — `purchases` **tidak** otomatis menambah stok di `inventory_items`. `inventory_item_id` cuma penanda opsional untuk laporan ("pembelian ini terkait barang inventory yang mana"), bukan trigger otomatis. Kalau nanti volume transaksi membesar dan butuh otomasi (pembelian → stok bertambah otomatis, konsumsi → stok berkurang otomatis, alert stok menipis), ini upgrade terpisah — jangan dibangun sekarang.
>
> **Revisi (6 Juli 2026):** didiskusikan ulang dengan user (dipicu pertanyaan "kenapa pembelian yang sudah di-tag tidak otomatis masuk ke stok?"), lalu diputuskan naikkan SATU tingkat otomasi minimal — bukan upgrade penuh yang tadinya ditunda: kalau `inventory_item_id` diisi, MENYIMPAN Pembelian BARU (create, bukan edit) otomatis mencatat transaksi "Masuk" sejumlah `qty` lewat `App\Services\InventoryService::recordTransaction()` (locking sama seperti transaksi manual). Konsumsi menu → stok berkurang otomatis dan alert stok menipis TETAP ditunda seperti semula, belum dibangun. Dua pengaman ditambahkan supaya otomasi minimal ini tidak diam-diam salah: (1) `purchases.unit` WAJIB sama persis (case-insensitive) dengan `inventory_items.unit` milik item yang di-tag — divalidasi di form, gagal simpan kalau beda, karena kedua kolom itu string bebas tanpa relasi/enum yang menjamin konsisten; (2) edit/hapus Pembelian yang SUDAH tersimpan **tetap tidak** menyesuaikan stok balik (sengaja, hindari logic pembalikan transaksi yang lebih rumit) — admin koreksi manual lewat Inventory kalau perlu.

---

## 6. Tabel Inventory — BARU

### `inventory_items`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `name` | string | mis. `"Sprei King"`, `"Sabun Tamu"` |
| `unit` | string | |
| `current_stock` | decimal, default 0 | di-update tiap ada `inventory_transactions` baru (aplikasi yang menjaga konsistensi, bukan dihitung ulang live tiap query) |
| `min_threshold` | decimal, nullable | dipakai untuk **indikator visual** "stok menipis" di tabel admin — bukan notifikasi/alert otomatis (tier sederhana) |
| `category` | string, nullable | |
| `active` | boolean, default true | |

### `inventory_transactions`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `inventory_item_id` | bigint FK → `inventory_items.id` | |
| `type` | enum: `in`,`out`,`adjustment` | |
| `qty` | decimal | |
| `date` | date | |
| `note` | string, nullable | |
| `recorded_by` | bigint FK → `admins.id` | |

Pencatatan **manual** oleh admin (barang masuk, keluar, atau koreksi stok opname) — TIDAK otomatis terhubung ke konsumsi menu. Pengecualian sejak revisi 6 Jul 2026 (§5): baris `type=in` BISA lahir otomatis dari `purchases` yang di-tag ke item ini (bukan dibuat manual lewat form Inventory), ditandai lewat kolom `note` ("Otomatis dari Pembelian #...").

---

## 7. Tabel Housekeeping (Cleaning) — BARU

> **Keputusan (4 Juli 2026):** granularitas **per tipe kamar**, bukan per unit fisik — konsisten dengan penundaan `room_units` (§2). Sistem tahu "One Bed Villa perlu dibersihkan setelah checkout tanggal X", tapi tidak melacak unit fisik yang mana; itu diketahui petugas di lapangan.

### `cleaning_tasks`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `room_type_id` | bigint FK → `rooms.id` | |
| `booking_item_id` | bigint FK → `booking_items.id`, nullable | diisi kalau task dipicu otomatis oleh checkout; null kalau manual/rutin |
| `trigger_source` | enum: `checkout`,`manual`,`recurring` | |
| `due_date` | date | |
| `status` | enum: `pending`,`done` | |
| `completed_by` | bigint FK → `admins.id`, nullable | |
| `completed_at` | timestamp, nullable | |
| `notes` | text, nullable | |

**Logika trigger otomatis:** saat `booking_items` (bookable_type=`room`) mencapai tanggal checkout / status booking induk berubah `checked_out`, Service layer otomatis membuat 1 baris `cleaning_tasks` (`trigger_source = checkout`, `room_type_id` dari item terkait, `due_date` = tanggal checkout). Untuk pembersihan rutin di luar siklus checkout (general cleaning mingguan, dsb.), admin membuat task manual (`trigger_source = manual`/`recurring`).

---

## 8. Tabel Konten (CMS Landing Page) — BARU

> **Keputusan (4 Juli 2026):** admin bisa edit **teks + gambar** landing page lewat panel (bukan hanya teks) — layout/struktur section tetap dikelola developer di kode, tapi isi (judul hero, teks tentang kami, kontak, gambar section) dipindah dari hardcode `index.html`/`i18n.js` ke database.

### `content_blocks`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `page` | string | mis. `home`, `about`, `contact` — pengelompokan di admin |
| `block_key` | string | mis. `hero_title`, `hero_subtitle`, `hero_image`, `about_text`, `about_image` |
| `type` | enum: `text`,`richtext`,`image` | menentukan tipe input di Filament (textarea vs file upload) |
| `value_id` | text, nullable | isi Bahasa Indonesia (utk `type` text/richtext) |
| `value_en` | text, nullable | isi English |
| `image_path` | string, nullable | utk `type = image` (satu gambar, tanpa versi bahasa) |
| `video_path` | string, nullable | **BARU (6 Jul 2026)** — video looping opsional utk `type = image`; kalau diisi, publik merender `<video muted loop playsinline>` dengan `image_path` sebagai poster/fallback, bukan `<img>` biasa. Generik (bisa dipakai block image mana pun ke depan), bukan spesifik satu `block_key`. |
| `sort_order` | smallint, default 0 | |
| `updated_at` | timestamp | |

Index: `UNIQUE(page, block_key)`

**Fallback:** kalau baris untuk `block_key` tertentu belum diisi admin, frontend jatuh ke teks default hardcode (supaya tidak tampil kosong sebelum admin sempat mengisi konten).

---

## 9. Tabel Admin, Pengaturan & Hak Akses

### `admins`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `name`, `email`, `password` | string | |

> **Keputusan (4 Juli 2026): multi-role dibangun sekarang**, bukan fase lanjutan — karena modul bertambah banyak (keuangan, inventory, cleaning), butuh pembatasan akses sejak awal. Peran (`role`) **tidak** disimpan sebagai kolom di `admins` — dipakai paket **`spatie/laravel-permission`**, yang menyediakan migration standarnya sendiri: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`. Jangan bangun sistem role kustom sendiri.
>
> Role yang didefinisikan (data seed, bukan skema): **Owner** (akses penuh semua modul), **Front Desk** (Bookings view+check-in/out, Cleaning Tasks view/selesaikan, Ketersediaan view — tanpa akses harga/katalog/diskon/approve pembatalan/keuangan), **Finance** (Pengeluaran, Pembelian, Inventory, semua Laporan — tanpa akses booking/katalog/approve pembatalan), **Cleaning Staff** (hanya Cleaning Tasks miliknya). Matrix permission lengkap per modul: lihat [ADMIN-PANEL.md](./ADMIN-PANEL.md).

### `settings` (key-value)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `key` | string, unique | mis. `tax_percent`, `currency_markup_percent`, `active_payment_methods` |
| `value` | text | |
| `type` | enum: `string`,`number`,`boolean`,`json` | |

`active_payment_methods` disimpan sebagai satu baris JSON array (mis. `["QRIS","BCA","OVO","CREDIT_CARD"]`) — urutan array = urutan tampil, ikon tetap hardcode di frontend. Upgrade ke tabel `payment_methods` terpisah hanya kalau fitur "sorot metode berdasarkan negara asal tamu" (BOOKING-FLOW.md §5.6) jadi dibangun.

### `activity_log`

Disediakan otomatis oleh package `spatie/laravel-activitylog` — `causer` merujuk `admins.id`. Penting sekarang karena multi-role aktif: setiap approve pembatalan, eksekusi refund, perubahan harga/diskon, dan pencatatan keuangan perlu jejak audit siapa-melakukan-apa.

---

## 10. Ringkasan Enum

| Field | Nilai |
|---|---|
| `bookings.status` | `hold` → `paid`/`confirmed` → `checked_in` → `checked_out` \| `expired` \| `cancel_requested` → `cancelled` → `refunded`/`partially_refunded` |
| `booking_items.unit` / `services.unit` | `night`, `hour`, `day`, `session` |
| `booking_items.bookable_type` / `price_overrides.bookable_type` | `room`, `service` |
| `blocks.blockable_type` | `room_type`, `room_unit`, `service` |
| `stay_assignments.status` | `assigned`, `checked_in`, `checked_out`, `cancelled` |
| `cancellation_requests.status` | `pending`, `approved`, `rejected` |
| `refunds.method` | `auto_card`, `manual_transfer` |
| `refunds.status` | `pending`, `processing`, `completed`, `failed` |
| `inventory_transactions.type` | `in`, `out`, `adjustment` |
| `cleaning_tasks.trigger_source` | `checkout`, `manual`, `recurring` |
| `cleaning_tasks.status` | `pending`, `done` |
| `content_blocks.type` | `text`, `richtext`, `image` |
| `settings.type` | `string`, `number`, `boolean`, `json` |

---

## 11. Prinsip Desain yang Dipegang

1. **Snapshot, bukan referensi live** — `booking_items.price_idr` (termasuk hasil `price_overrides`) dan `bookings.display_rate/display_total` disalin saat transaksi dibuat.
2. **IDR sebagai satuan bulat** (integer), bukan desimal — `display_total` boleh desimal karena estimasi, bukan tagihan resmi.
3. **Idempotensi via `xendit_events.event_id` unique**.
4. **Polymorphic tanpa FK constraint keras** (`booking_items.bookable_*`, `blocks.blockable_*`, `price_overrides.bookable_*`) — integritas dijaga di Service layer.
5. **Lazy init** tetap berlaku untuk `stay_inventory`/`service_capacity`.
6. **Modul operasional (pengeluaran/pembelian/inventory) sengaja didekopel** — tidak ada otomasi lintas modul (pembelian ≠ otomatis nambah stok) di tahap ini, demi kesederhanaan; upgrade ke otomasi adalah keputusan terpisah nanti.
7. **Mekanisme vs kebijakan dipisah** — `refunds` mendesain **cara eksekusi** (auto kartu / manual transfer), bukan **besaran/kebijakan** (persentase, jendela waktu) yang masih menunggu keputusan pemilik.

---

## 12. Pemetaan ke Laravel Migration

```
1.  admins
2.  roles, permissions, model_has_roles, model_has_permissions, role_has_permissions  (paket spatie/laravel-permission)
3.  rooms
4.  services
5.  menu_items
6.  settings
7.  content_blocks
8.  price_overrides        (FK: polymorphic ke rooms/services)
9.  stay_inventory          (FK: rooms)
10. service_capacity        (FK: services)
11. blocks
12. inventory_items
13. inventory_transactions  (FK: inventory_items, admins)
14. expenses                (FK: admins)
15. purchases                (FK: admins, inventory_items nullable)
16. bookings
17. booking_items            (FK: bookings)
18. cancellation_requests   (FK: bookings, admins)
19. refunds                  (FK: bookings, cancellation_requests, admins)
20. cleaning_tasks           (FK: rooms, booking_items nullable, admins)
21. xendit_events
22. activity_log             (via package, terpisah)

--- fase lanjutan, belum dijalankan sekarang ---
23. room_units               (FK: rooms)              — DITUNDA, lihat §2
24. stay_assignments         (FK: booking_items, room_units) — DITUNDA bersama #23
```

---

## 13. Ringkasan Keputusan Revisi Ini & Yang Masih Terbuka

**Sudah diputuskan (4 Juli 2026):**
- Format `code` booking → §4.1.
- `room_units`/`stay_assignments` → ditunda (§2), termasuk untuk kebutuhan cleaning (§7 cukup per tipe kamar).
- `active_payment_methods` → JSON di `settings` (§9).
- Modul pengeluaran/pembelian/inventory → tier pencatatan sederhana; pembelian yang di-tag otomatis nambah stok saat dibuat (revisi 6 Jul 2026), sisanya (konsumsi menu → stok berkurang, alert stok menipis) tetap manual (§5, §6).
- CMS landing page → teks + gambar bisa diedit admin (§8).
- Hak akses multi-role → dibangun sekarang, pakai `spatie/laravel-permission` (§9).
- Mekanisme refund → auto (kartu) vs manual transfer (VA/QRIS/e-wallet), lihat §4.4.

**Masih terbuka (bukan soal skema, tapi kebijakan bisnis):**
1. **Angka kebijakan refund** — berapa persen refund penuh/sebagian, jendela waktu H- berapa hari sebelum check-in. Skema `refunds` sudah siap menampung begitu angka ini disepakati (lihat memori `kooka-refund-deferred`).
2. Apakah `bookings.status` langsung berubah ke `cancel_requested` saat tamu submit request, atau tetap diam sampai admin memutuskan (lihat API-CONTRACT.md §7 poin 1) — belum berubah dari revisi sebelumnya.
3. Sumber tanggal hari libur/tanggal merah untuk `price_overrides` — diinput manual oleh admin per tanggal (rekomendasi, karena hari libur nasional Indonesia sebagian mengikuti kalender Hijriah yang berubah tiap tahun dan lebih aman diinput manual daripada bergantung API eksternal), atau perlu integrasi kalender otomatis? Rekomendasi: manual dulu, cukup untuk skala guesthouse kecil.

---

## 14. Tabel Galeri Pengalaman (Landing Page) — BARU (5 Juli 2026)

> **Keputusan (5 Juli 2026):** user minta section baru di landing page menampilkan "pengalaman tinggal di KOOKA" — galeri foto DAN video suasana. Setelah diskusi 2 konsep (mosaik bento vs filmstrip horizontal), dipilih GABUNGAN: filmstrip "Sorotan" (item `is_featured=true`) + grid ber-filter kategori ("Jelajahi Semua") menampilkan SEMUA item aktif.
>
> **Revisi (6 Juli 2026):** setelah data dummy tampil, kedua bagian TIDAK lagi satu halaman — Sorotan tetap jadi teaser di landing page, grid "Jelajahi Semua" dipindah ke halaman terpisah `/galeri` (`GalleryPageController`), pola yang sama dengan Menu Makanan yang sudah lebih dulu punya halaman sendiri. Skema tabel di bawah TIDAK berubah — ini murni keputusan tampilan/routing, `HomeController` dan `GalleryPageController` sama-sama membaca tabel yang sama, hanya beda filter (`is_featured` vs semua item aktif).

### `gallery_items`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `category` | string | Slug bebas diisi admin (bukan enum) — mis. `kamar_suite`, `taman_umum`, `momen_tamu`. Filter pill di situs publik dibangun dari kategori yang benar-benar dipakai baris aktif. |
| `type` | enum: `photo`,`video` | |
| `media_path` | string, nullable | `type=photo`: gambar itu sendiri. `type=video`: THUMBNAIL video (video sungguhan di `video_url`). Path relatif disk `public` (upload admin) atau URL eksternal penuh (sama pola dengan `rooms.images`/`content_blocks.image_path`). |
| `video_url` | string, nullable | Hanya `type=video`. Link YouTube dikonversi otomatis ke iframe embed (`HomeController::youtubeEmbedUrl()`); link lain (Instagram, dst.) dibuka di tab baru saat diklik — platform tsb. tidak mengizinkan embed iframe sederhana tanpa skrip resmi mereka. |
| `caption_id`, `caption_en` | string, nullable | Keterangan singkat bilingual, tampil di filmstrip & grid. |
| `duration_label` | string(10), nullable | Label durasi DEKORATIF SAJA (mis. "0:32"), diketik manual admin — bukan hasil parsing metadata video sungguhan (di luar skala proyek ini). |
| `is_featured` | boolean, default false | true = tampil di filmstrip "Sorotan". Item tetap muncul juga di grid "Jelajahi Semua" (tidak saling eksklusif). |
| `sort_order` | smallint, default 0 | Menentukan urutan tampil DAN urutan kemunculan kategori di filter pill (bukan alfabetis). |
| `active` | boolean, default true | |
| `created_at`, `updated_at` | timestamp | |

**Kenapa video pakai `video_url` terpisah, bukan upload file video langsung**: hosting file video di server kecil (VPS guesthouse) berat untuk bandwidth/storage; embed dari YouTube (gratis, CDN mereka sendiri) jauh lebih murah dan sudah cukup untuk kebutuhan showcase suasana. `media_path` untuk video HANYA menyimpan thumbnail (gambar diam), supaya tamu tidak perlu memuat player video dulu cuma untuk melihat preview di grid/filmstrip.

---

*Dokumen ini adalah rujukan skema tunggal untuk implementasi — dokumen arsitektur/availability/booking-flow/admin-panel sebelumnya tetap jadi rujukan naratif (kenapa desainnya begini), skema teknis persisnya mengacu ke sini.*
