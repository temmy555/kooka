# System Design — Panel Admin (Filament)

> Lampiran teknis dari [RENCANA-TEKNIS.md](./RENCANA-TEKNIS.md), [AVAILABILITY.md](./AVAILABILITY.md), [BOOKING-FLOW.md](./BOOKING-FLOW.md), dan skema di [ERD.md](./ERD.md).
> Styling & branding panel mengacu ke [DESIGN-SYSTEM.md](./DESIGN-SYSTEM.md) §8.
> Fokus dokumen ini: **apa yang bisa dikelola pemilik/admin**, struktur navigasi, peran & izin, dan alur kerja (workflow) di panel.
> **Revisi 4 Juli 2026 (v2):** menambahkan modul harga dinamis, keuangan (pengeluaran/pembelian), inventory, cleaning, CMS landing page, dan **hak akses multi-role dibangun sekarang** (bukan fase lanjutan seperti draf awal). Lihat §9 untuk ringkasan.
> Status: draft untuk disepakati.

---

## 1. Ringkasan, Pengguna & Peran

Panel admin dibangun dengan **Filament** (versi stabil terkini per Juli 2026: 5.x) di atas Laravel — satu aplikasi yang sama dengan situs publik (modular monolith, RENCANA-TEKNIS.md §3).

**Keputusan (4 Juli 2026): hak akses multi-role dibangun sejak awal**, bukan ditunda, karena modul yang dikelola sudah bertambah banyak (keuangan, inventory, cleaning) sehingga pembatasan akses lebih penting sejak hari pertama. Implementasi pakai `spatie/laravel-permission` + Filament Shield (ERD.md §9) — **jangan bangun sistem role kustom sendiri**.

### 1.1 Peran (Role)

| Peran | Untuk siapa | Cakupan akses |
|---|---|---|
| **Owner** | Pemilik | Semua modul tanpa terkecuali |
| **Front Desk** | Staf resepsionis | Booking (lihat, check-in/out), Cleaning Tasks (lihat & tandai selesai), Ketersediaan (lihat + blok manual) |
| **Finance** | Staf keuangan/pembukuan | Pengeluaran, Pembelian, Inventory, semua Laporan |
| **Cleaning Staff** | Petugas kebersihan | Hanya Cleaning Tasks (lihat tugas, tandai selesai) — akses paling terbatas |

### 1.2 Matrix Permission per Modul

| Modul | Owner | Front Desk | Finance | Cleaning Staff |
|---|---|---|---|---|
| Bookings (lihat, check-in/out) | ✅ | ✅ | lihat saja | ❌ |
| Permintaan Pembatalan (approve/tolak) | ✅ | ❌ | ❌ | ❌ |
| Refund (eksekusi/tandai selesai) | ✅ | ❌ | ✅ | ❌ |
| Ketersediaan (blok manual) | ✅ | ✅ | ❌ | ❌ |
| Katalog & Harga/Diskon | ✅ | ❌ | ❌ | ❌ |
| CMS Landing Page | ✅ | ❌ | ❌ | ❌ |
| Pengeluaran & Pembelian | ✅ | ❌ | ✅ | ❌ |
| Inventory | ✅ | ❌ | ✅ | ❌ |
| Cleaning Tasks | ✅ | ✅ (lihat/assign) | ❌ | ✅ (lihat milik sendiri, tandai selesai) |
| Laporan (pendapatan, pengeluaran, laba-rugi) | ✅ | ❌ | ✅ | ❌ |
| Pengaturan & Admin/Pengguna | ✅ | ❌ | ❌ | ❌ |

> **Catatan implementasi:** meski Finance bisa "eksekusi/tandai selesai" refund, **approval pembatalan tetap wewenang Owner saja** — Finance hanya menindaklanjuti sisi pembayarannya (upload bukti transfer manual, atau memantau status refund kartu) setelah Owner menyetujui. Ini memisahkan "keputusan boleh/tidak dibatalkan" dari "eksekusi pengembalian dana."

---

## 2. Struktur Navigasi Panel

```
Dashboard
├── Pemesanan
│   ├── Bookings (semua status)
│   ├── Permintaan Pembatalan   ← approval, Owner saja
│   └── Refund                  ← eksekusi/tandai selesai, Owner + Finance
├── Ketersediaan
│   ├── Blok Manual (maintenance/acara privat)
│   └── (Penetapan Unit Fisik — DITUNDA, lihat ERD.md §2)
├── Housekeeping
│   └── Jadwal Cleaning (per tipe kamar, trigger checkout/manual)
├── Katalog & Harga
│   ├── Rooms (tipe kamar)
│   ├── Services (layanan/tur)
│   ├── Menu Items
│   └── Diskon & Harga Musiman (price_overrides)
├── Konten
│   └── Landing Page (CMS teks + gambar)
├── Keuangan
│   ├── Pengeluaran
│   ├── Pembelian
│   └── Inventory
├── Laporan
│   ├── Pendapatan
│   ├── Pengeluaran & Laba-Rugi
│   └── Asal Tamu (domestik vs mancanegara)
└── Pengaturan
    ├── Pajak & Markup Kurs
    ├── Metode Bayar Aktif (Xendit)
    └── Admin/Pengguna & Role
```

---

## 3. Resource per Modul

### 3.1 Bookings (resource inti)

**Table columns:** kode booking, nama tamu, negara asal, item ringkas (badge jumlah item), total IDR, `status` (badge warna sesuai DESIGN-SYSTEM.md §2.1), tanggal check-in terdekat, dibuat pada.

**Filter:** status, rentang tanggal check-in, metode bayar, domestik/mancanegara (`guest_country`).

**Relation manager:** `booking_items` (baris kamar/layanan/tur, dengan jadwal masing-masing — ERD.md §4).

**Actions:**
- **Tandai Check-in** / **Tandai Check-out** — update status. Saat "Tandai Check-out" untuk item kamar, otomatis membuat baris `cleaning_tasks` (ERD.md §7, §3.3 dokumen ini).
- **Kirim Ulang Notifikasi** — retry email/WA.
- **Lihat Detail Pembayaran Xendit** — `xendit_invoice_id`, status webhook terakhir (read-only).

**Yang secara sengaja TIDAK ada:** tombol "Tandai Lunas" manual — status `paid` **hanya** boleh berubah lewat webhook Xendit (BOOKING-FLOW.md §4.3). Assign unit fisik juga tidak ada — ditunda (ERD.md §2).

### 3.2 Permintaan Pembatalan

Resource terpisah dari Bookings — antrean kerja khusus. **Hanya Owner** yang bisa approve/tolak (§1.2).

**Table columns:** kode booking, tamu, alasan pembatalan (diisi tamu), tanggal request, "jarak ke check-in" (dihitung otomatis).

**Actions:**
- **Setujui** — form catatan admin → status `cancellation_requests` jadi `approved` → status booking jadi `cancelled` → lepas kembali inventaris (AVAILABILITY.md §7) → **otomatis membuat baris `refunds`** (ERD.md §4, method ditentukan dari `bookings.payment_method`) → trigger notifikasi ke tamu.
- **Tolak** — form alasan → status booking kembali seperti sebelumnya, notifikasi ke tamu.

> Jumlah refund (`amount_idr`) diisi admin saat approve — **kebijakan persentase/jendela waktu masih menunggu keputusan pemilik** (memori `kooka-refund-deferred`); sementara bisa default ke total penuh sampai kebijakan final ada.

### 3.3 Refund (BARU)

Resource terpisah untuk memantau/menindaklanjuti eksekusi pengembalian dana yang dipicu dari §3.2.

**Table columns:** kode booking, jumlah, `method` (`auto_card`/`manual_transfer`), `status`, tanggal dibuat.

**Actions:**
- Untuk `method = auto_card`: **read-only** — status mengikuti respons Xendit Refund API (`xendit_refund_id`, `processing` → `completed`/`failed`). Tidak ada tombol manual override status di sini, konsisten dengan prinsip "status resmi dari sistem pembayaran, bukan diklik admin."
- Untuk `method = manual_transfer`: tombol **"Tandai Sudah Ditransfer"** — form upload bukti (`proof_file`) → status jadi `completed`. **Transfer uangnya sendiri dilakukan admin di luar sistem** (lewat aplikasi bank/e-wallet) — panel hanya mencatat buktinya.

Akses: Owner + Finance (§1.2).

### 3.4 Ketersediaan (Availability)

- **Blok Manual**: form (room type/service, rentang tanggal, alasan) → tabel `blocks`. Akses: Owner + Front Desk.
- **Kalender visual**: `units_booked`/`units_total` per tipe kamar per hari.
- Penetapan unit fisik: **tidak ada**, ditunda (ERD.md §2).

### 3.5 Housekeeping — Jadwal Cleaning (BARU)

**Table columns:** tipe kamar, tanggal jatuh tempo (`due_date`), sumber (`checkout`/`manual`/`recurring`), status (`pending`/`done`).

**Actions:**
- **Tandai Selesai** — dicatat `completed_by` + `completed_at`. Bisa dilakukan Front Desk atau Cleaning Staff (§1.2).
- **Buat Tugas Manual** — untuk cleaning rutin di luar siklus checkout (mis. deep-clean mingguan) — Front Desk/Owner.

Task otomatis muncul di sini setiap ada checkout kamar (ERD.md §7) — tidak perlu diinput manual untuk kasus normal.

### 3.6 Katalog & Harga (Rooms / Services / Menu / Diskon)

CRUD standar Filament Resource: nama ID/EN, deskripsi ID/EN, harga dasar IDR, kapasitas, gambar, status aktif/nonaktif. **Field harga selalu dalam IDR** (BOOKING-FLOW.md §5).

**Diskon & Harga Musiman** (`price_overrides`, ERD.md §2) — resource terpisah:
- Form: pilih kamar/layanan, label (mis. "Promo 17 Agustus"), harga override, rentang tanggal (atau kosong = permanen sampai dinonaktifkan), toggle "tampilkan harga asli dicoret".
- Preview di form menunjukkan tampilan harga coret ke tamu (konsisten pola visual DESIGN-SYSTEM.md).
- Dipakai juga untuk **harga hari libur/tanggal merah** — admin input tanggalnya manual per kejadian (bukan integrasi kalender otomatis, lihat ERD.md §13 poin 3), dengan harga override yang **lebih tinggi** dari dasar dan toggle "coret" dimatikan (karena ini kenaikan, bukan diskon).

### 3.7 Konten — CMS Landing Page (BARU)

Resource `content_blocks` (ERD.md §8), dikelompokkan per `page` di navigasi (Home, Tentang, Kontak). Form per blok: textarea ID + EN untuk teks, file upload untuk gambar — tipe input menyesuaikan `content_blocks.type`. Preview live opsional (nice-to-have, bukan wajib fase awal).

Akses: Owner saja.

### 3.8 Keuangan — Pengeluaran, Pembelian, Inventory (BARU)

**Pengeluaran** (`expenses`): form sederhana (kategori, deskripsi, jumlah, tanggal, upload bukti). List + filter per kategori/periode.

**Pembelian** (`purchases`): form (nama barang, supplier, qty+satuan, harga satuan → total otomatis dihitung, tanggal, upload bukti, tag opsional ke Inventory item). **Tidak otomatis menambah stok** (ERD.md §5) — kalau barang yang dibeli perlu tercatat di stok, admin input manual di Inventory.

**Inventory** (`inventory_items` + `inventory_transactions`): daftar barang dengan `current_stock` — baris berwarna/badge kalau di bawah `min_threshold` (indikator visual, bukan notifikasi push). Action "Catat Masuk/Keluar/Koreksi" membuka form transaksi yang meng-update `current_stock`.

Akses: Owner + Finance.

### 3.9 Laporan

- **Pendapatan** — total `paid` per periode, breakdown kamar/layanan/tur, IDR.
- **Pengeluaran & Laba-Rugi** (BARU) — total `expenses` + `purchases` per periode, dibandingkan dengan Pendapatan → angka laba-rugi kasar. **Catatan:** ini laporan kas sederhana, bukan laporan akuntansi penuh (tidak ada akrual/depresiasi) — cukup untuk kebutuhan pemantauan operasional guesthouse kecil.
- **Asal Tamu** — domestik vs mancanegara, mengukur efektivitas kanal tamu asing (BOOKING-FLOW.md §5.6).

Dibangun sebagai Filament Widgets (StatsOverview + Chart), read-only/agregat. Akses: Owner + Finance (Asal Tamu: Owner saja, karena lebih ke arah keputusan pemasaran).

### 3.10 Pengaturan

- **Pajak & Markup Kurs** — dari `settings`, bisa diubah tanpa deploy ulang.
- **Metode Bayar Aktif** — checkbox aktif/nonaktif per metode Xendit, urutan tampil (ERD.md §9).
- **Admin/Pengguna & Role** — kelola akun admin + assign role (§1.1) via Filament Shield.

Akses: Owner saja untuk seluruh §3.10.

---

## 4. Dashboard (halaman utama panel)

Widget disesuaikan per role — Owner melihat semua, role lain hanya widget relevan cakupannya:

1. **Booking hari ini** — check-in & check-out yang perlu ditindaklanjuti. *(Owner, Front Desk)*
2. **Permintaan pembatalan tertunda** — badge jumlah. *(Owner)*
3. **Cleaning tasks pending** — badge jumlah tugas belum selesai. *(Owner, Front Desk, Cleaning Staff)*
4. **Pendapatan bulan berjalan** (IDR) — angka + tren. *(Owner, Finance)*
5. **Okupansi kamar** — persentase unit terisi. *(Owner, Front Desk)*
6. **Invoice Xendit pending** — booking `hold` yang belum dibayar, untuk pemantauan (otomatis expired oleh job, bukan ditindak manual). *(Owner)*
7. **Refund pending** — badge jumlah refund `manual_transfer` yang belum ditandai selesai. *(Owner, Finance)*
8. **Stok menipis** — daftar inventory item di bawah `min_threshold`. *(Owner, Finance)*

---

## 5. Keamanan & Audit

- Login admin wajib (email+password); **2FA direkomendasikan** mengingat panel sekarang mengontrol harga, keuangan, dan persetujuan pembatalan — lebih penting dari draf sebelumnya karena cakupan modul membesar.
- **Activity log** (`spatie/laravel-activitylog`, ERD.md §9): approve/tolak pembatalan, eksekusi refund, perubahan harga/diskon, pencatatan pengeluaran/pembelian, perubahan konten CMS — semua tercatat siapa-kapan-nilai lama→baru.
- Aksi sensitif (approve pembatalan, tandai refund selesai, ubah harga aktif) pakai konfirmasi modal (`requiresConfirmation()`).
- **Pemisahan wewenang (segregation of duties)**: approval pembatalan (Owner) terpisah dari eksekusi refund (Owner/Finance) — mencegah satu orang staf non-owner memutuskan sekaligus mengeksekusi pengembalian dana sendirian.

---

## 6. Branding & Styling Panel

Lihat [DESIGN-SYSTEM.md §8](./DESIGN-SYSTEM.md#8-penerapan-ke-panel-admin-filament): registrasi warna brand, font `Inter`, sidebar `--sage-900`. Untuk **harga coret** (diskon, §3.6), pola visual mengikuti komponen yang akan didokumentasikan di DESIGN-SYSTEM.md (harga asli strikethrough + badge promo).

---

## 7. Urutan Implementasi

| Tahap | Hasil |
|---|---|
| 1 | Setup Filament + `spatie/laravel-permission`/Shield sejak awal + role seed (Owner/Front Desk/Finance/Cleaning Staff) + styling brand |
| 2 | Resource Rooms/Services/Menu Items (katalog dasar) |
| 3 | Resource Bookings (read + status badge) + relation manager booking_items |
| 4 | Ketersediaan: Blok Manual + kalender okupansi |
| 5 | Resource Permintaan Pembatalan + workflow approve/tolak → auto-create Refund |
| 6 | Resource Refund (auto_card read-only view, manual_transfer tandai-selesai) |
| 7 | Diskon & Harga Musiman (`price_overrides`) |
| 8 | Housekeeping — Jadwal Cleaning + trigger otomatis dari checkout |
| 9 | CMS Landing Page (`content_blocks`) |
| 10 | Keuangan: Pengeluaran, Pembelian, Inventory |
| 11 | Dashboard widgets (§4) + Laporan lengkap (termasuk Laba-Rugi) |
| 12 | Pengaturan (pajak/kurs/metode bayar) dipindah ke DB |
| 13 | 2FA + activity log penuh + pengetatan permission matrix final |

---

## 8. Yang Masih Perlu Keputusan Pemilik

1. Angka kebijakan refund (persentase, jendela waktu H-) — belum terkait skema, tapi menentukan default `refunds.amount_idr` (memori `kooka-refund-deferred`).
2. Sumber tanggal hari libur untuk harga musiman — manual per kejadian (rekomendasi) atau ada kebutuhan integrasi kalender otomatis nanti (ERD.md §13 poin 3).
3. Apakah butuh 2FA sejak tahap awal atau bisa menyusul di tahap 13.
4. Siapa saja yang akan menempati role Front Desk/Finance/Cleaning Staff dalam waktu dekat — memengaruhi urgensi tahap 1 (seed akun & role sungguhan vs sekadar Owner dulu, role lain menyusul kalau staf sudah direkrut).

---

*Dokumen ini fokus pada desain fungsional & alur kerja panel. Detail teknis kode (struktur folder Filament Resource, class names) dibahas saat implementasi.*
