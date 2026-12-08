# PRD / Project Brief — KOOKA Residence Surabaya

> Konsolidasi ringkas dari semua keputusan yang tersebar di 7 dokumen + memori proyek. Sanity check terakhir sebelum kunci ke implementasi — kalau ada scope yang salah/kurang, jauh lebih murah dikoreksi di sini daripada ketahuan di tengah build.
> Status: draft untuk disepakati. Tanggal: 4 Juli 2026.

---

## 1. Ringkasan Produk

Membangun ulang website **KOOKA Residence Surabaya** (guesthouse/villa di Jl. Darmo Permai Selatan XVI/28, Surabaya) menggantikan situs Wix lama yang berantakan. Bukan sekadar situs profil — proyek ini berkembang menjadi **sistem operasional ringan** untuk guesthouse: booking + pembayaran end-to-end, panel admin untuk kelola katalog/harga/konten, plus modul operasional (keuangan sederhana, inventory, jadwal cleaning) dengan hak akses berjenjang untuk beberapa staf.

Target pengguna: tamu domestik dan tamu mancanegara (booking langsung tanpa perlu akun), serta pemilik + staf (Front Desk, Finance, Cleaning) lewat panel admin.

---

## 2. Latar Belakang

Situs lama (kookaresidencesurabaya.com, Wix) tidak mendukung booking online yang layak — pemesanan kemungkinan besar manual lewat WhatsApp/telepon. Prototipe statis (HTML/CSS/JS, di workspace ini) sudah dibangun lebih dulu untuk memvalidasi tampilan & alur (bilingual ID/EN, multi-currency display, keranjang multi-item, simulasi checkout Xendit, halaman Kelola Pesanan berbasis localStorage) sebelum masuk ke pembangunan backend sungguhan — yang menjadi fokus seluruh dokumen teknis di bawah ini.

---

## 3. Tujuan & Kriteria Sukses

Proyek ini berhasil bila:
1. Tamu domestik **dan** mancanegara bisa memesan kamar/layanan dan membayar online tanpa perlu bantuan manual dari pemilik.
2. Tidak ada kasus **overbooking** (dua pemesanan merebut slot yang sama) — divalidasi lewat test konkurensi, bukan cuma "kelihatannya aman".
3. Pemilik bisa mengelola **seluruh** operasional (katalog, harga, konten landing page, pesanan, pembatalan/refund, keuangan sederhana, stok, jadwal cleaning) dari satu panel admin, tanpa perlu developer untuk perubahan rutin.
4. Staf tambahan (Front Desk/Finance/Cleaning) bisa diberi akses **terbatas** sesuai peran, tidak semua-atau-tidak-ada.
5. Tamu bisa mengecek status pesanannya sendiri (kode + email) tanpa perlu akun/login.

---

## 4. Target Pengguna

| Peran | Kebutuhan utama |
|---|---|
| Tamu domestik | Booking cepat, bahasa Indonesia, harga dalam Rupiah, metode bayar lokal (QRIS/VA/e-wallet) |
| Tamu mancanegara | Bahasa Inggris, estimasi harga dalam mata uang familiar (USD/SGD/AUD, dan kemungkinan tambahan — lihat §11), kartu asing atau QRIS cross-border (SG/MY/TH/JP/KR/CN/IN) |
| Pemilik (Owner) | Akses penuh: katalog, harga, konten, pesanan, approve pembatalan+refund, keuangan, semua laporan |
| Staf Front Desk | Lihat/kelola pesanan, check-in/out, jadwal cleaning, blokir ketersediaan — **tanpa** akses keuangan |
| Staf Finance | Pengeluaran, pembelian, inventory, laporan — **tanpa** akses approve pembatalan |
| Staf Cleaning | Hanya tugas cleaning miliknya sendiri |

---

## 5. Cakupan Fitur (Scope)

| Fitur | Status | Dokumen rujukan |
|---|---|---|
| Booking multi-item (kamar + layanan/tur sekaligus) | Didesain penuh | BOOKING-FLOW.md, AVAILABILITY.md, API-CONTRACT.md |
| Pembayaran online via Xendit (QRIS/VA/e-wallet/kartu) | Didesain penuh | BOOKING-FLOW.md, RENCANA-TEKNIS.md §5 |
| Estimasi multi-currency (IDR sumber kebenaran, tampilan USD/SGD/AUD+) | Didesain penuh — **display-only**, penagihan final selalu IDR (batasan regulasi BI, bukan pilihan teknis) | BOOKING-FLOW.md, memori `kooka-xendit-multicurrency` |
| Channel pembayaran lintas negara nyata: kartu asing + QRIS cross-border | Didesain, tapi aktivasinya perlu konfirmasi ke Xendit saat setup akun produksi | BOOKING-FLOW.md §11 |
| Kelola Pesanan (lookup kode + email, tanpa akun) | Didesain penuh | RENCANA-TEKNIS.md §6, API-CONTRACT.md |
| Kode booking aman (acak + tidak bisa ditebak/dienumerasi) | Diputuskan & didesain | ERD.md §4.1 |
| Anti-overbooking (allotment counter + transaksi atomik) | Didesain penuh, rencana test konkurensi disiapkan | AVAILABILITY.md, TESTING-STRATEGY.md §4 |
| Pembatalan via request tamu + approval admin (bukan instan) | Didesain penuh | BOOKING-FLOW.md §10, ADMIN-PANEL.md |
| Refund otomatis (kartu, via Xendit API) vs manual transfer (VA/QRIS/e-wallet, admin upload bukti) | Mekanisme didesain penuh; **angka kebijakan** (persen, jendela waktu) masih terbuka | ERD.md §4, BOOKING-FLOW.md §10, memori `kooka-refund-deferred` |
| Panel admin: kelola katalog (kamar/layanan/menu) + harga | Didesain penuh | ADMIN-PANEL.md |
| Harga diskon (strikethrough) & harga musiman/hari libur | Didesain penuh (satu tabel `price_overrides` untuk keduanya) | ERD.md, BOOKING-FLOW.md §9, DESIGN-SYSTEM.md §3.2.1 |
| CMS landing page (teks + gambar) | Didesain penuh | ADMIN-PANEL.md, ERD.md (`content_blocks`) |
| Pengeluaran & pembelian (pencatatan sederhana) | Didesain — sengaja **tidak** otomatis terhubung ke inventory | ERD.md, ADMIN-PANEL.md |
| Log aplikasi teknis (rotasi per jam, channel terpisah untuk webhook Xendit & booking lock) | Didesain penuh — beda dari Activity Log bisnis | RENCANA-TEKNIS.md §12 |
| Inventory (stok in/out manual, indikator stok rendah visual) | Didesain — **tanpa** alert otomatis, tanpa reorder otomatis | ERD.md, ADMIN-PANEL.md |
| Jadwal cleaning berulang (per tipe kamar, auto-trigger saat checkout) | Didesain — granularitas per tipe kamar, bukan per unit fisik | ERD.md, ADMIN-PANEL.md |
| Laporan pemasukan/pengeluaran | Didesain (dashboard widgets + laporan) | ADMIN-PANEL.md §4, §7 |
| Hak akses berjenjang (RBAC): Owner/Front Desk/Finance/Cleaning Staff | Didesain penuh, dibangun sejak awal (bukan ditunda) | ADMIN-PANEL.md §1 |
| Test strategy (konkurensi booking + idempotensi webhook) | Didesain penuh | TESTING-STRATEGY.md |
| Skema database lengkap (24 entitas, 2 di antaranya ditunda) | Didesain penuh, migration SQL PostgreSQL siap pakai | ERD.md, `database/sql/` |

---

## 6. Di Luar Cakupan (Out of Scope Sekarang)

Ditunda dengan sengaja, bukan terlewat — jangan dibangun sampai ada keputusan baru dari pemilik:

- **`room_units` / `stay_assignments`** (penetapan unit fisik kamar, papan kalender per unit) — anti-overbooking sudah aman lewat allotment counter tanpa ini; direvisit kalau pemilik ingin papan kalender per unit fisik atau housekeeping per unit, bukan per tipe.
- **Channel manager** (sinkron otomatis Booking.com/Airbnb) — direvisit bila kanal distribusi bertambah.
- **Aplikasi mobile / API publik penuh** — arsitektur sudah *future-proof* untuk ini (logika di Service layer, tinggal expose sebagai REST API), tapi tidak dibangun sekarang.
- **Otomasi penuh pembelian↔stok** (reorder otomatis, alert stok rendah otomatis) — sekarang hanya indikator visual manual.
- **2FA untuk admin** — bisa menyusul di tahap implementasi lanjutan (ADMIN-PANEL.md tahap 13), tidak wajib di tahap awal.
- **Integrasi kalender hari libur otomatis** — tanggal musiman/hari libur diinput manual oleh admin (rekomendasi, karena kalender Hijriah bergeser tiap tahun).

---

## 7. Batasan & Regulasi

- **Penagihan wajib IDR** — merchant Indonesia (termasuk KOOKA lewat Xendit) hanya boleh settle dalam Rupiah per regulasi Bank Indonesia. Ini bukan keterbatasan teknis Xendit maupun pilihan kesederhanaan — ini batasan hukum. Multi-currency yang dibangun adalah **estimasi tampilan**, bukan penagihan multi-currency sungguhan. (memori `kooka-xendit-multicurrency`)
- **Status pembayaran hanya dipercaya dari webhook server**, tidak pernah dari sisi browser (RENCANA-TEKNIS.md §5) — prinsip keamanan wajib, bukan opsional.
- **Data historis tidak boleh terhapus** — kebijakan FK delete-rule (`RESTRICT` untuk referensi ke admin/katalog yang punya riwayat transaksi) memastikan data keuangan/booking lama tidak bisa hilang gara-gara admin/kamar dihapus (ERD.md, `database/sql/README.md`).

---

## 8. Peran & Tanggung Jawab (Ringkas)

Matrix lengkap ada di ADMIN-PANEL.md §1.2. Prinsip kunci: **segregation of duties** untuk pembatalan+refund — approval pembatalan hanya Owner, eksekusi refund Owner+Finance. Ini desain sengaja, bukan kebetulan, supaya satu orang tidak bisa sendirian menyetujui dan mencairkan refund.

---

## 9. Arsitektur Ringkas

**Modular monolith**: satu aplikasi Laravel (UI publik + panel admin Filament + API tipis) dengan database PostgreSQL terpisah, plus **Redis** untuk cache/queue/session (notifikasi email/WA, cache katalog & harga, rate limiting endpoint publik). Logika bisnis di *Service layer* supaya bisa di-expose sebagai API kapan pun tanpa menulis ulang. Dipilih karena skala guesthouse kecil, tim kecil, dan kebutuhan SEO (server-rendered) — bukan karena keterbatasan, tapi karena decoupled (SPA+API terpisah) baru sepadan di skala yang lebih besar. Detail penuh: RENCANA-TEKNIS.md §2–§3, §7.

---

## 10. Timeline Implementasi (Ringkasan, Perlu Di-refresh untuk Scope v2)

Urutan awal (RENCANA-TEKNIS.md §8) dibuat sebelum scope v2 (keuangan, inventory, cleaning, CMS, RBAC) — urutan detail 13 tahap yang sudah memasukkan modul-modul ini ada di ADMIN-PANEL.md §7. Ringkasan arah besar:

1. Setup Laravel + DB + panel admin dasar (katalog/harga)
2. Situs publik menarik data dari DB (bukan hardcode JS lagi)
3. Alur booking + ketersediaan + invoice Xendit + webhook
4. Kelola Pesanan berbasis DB
5. Manajemen pesanan + status di admin
6. Housekeeping/cleaning, katalog & harga lanjutan (diskon/musiman)
7. CMS konten
8. Keuangan: pengeluaran/pembelian/inventory
9. Dashboard widgets + laporan lengkap
10. Pengaturan dipindah ke DB
11. 2FA + activity log penuh + pengetatan permission final

*(Lihat ADMIN-PANEL.md §7 untuk breakdown 13 tahap penuh.)*

---

## 11. Risiko & Mitigasi

| Risiko | Mitigasi |
|---|---|
| Overbooking saat trafik bersamaan | Allotment counter + transaksi atomik/guarded UPDATE (AVAILABILITY.md §5); test konkurensi wajib sebelum rilis (TESTING-STRATEGY.md §4) |
| Webhook diproses dobel (retry Xendit) | Unique constraint `xendit_events.event_id`; test idempotensi wajib (TESTING-STRATEGY.md §5) |
| Refund dieksekusi tanpa persetujuan / oleh satu orang saja | Approval terpisah dari eksekusi (segregation of duties); hanya Owner bisa approve |
| Kode booking ditebak/dienumerasi pihak luar | Format acak + exclude karakter ambigu, bukan sequential (ERD.md §4.1) |
| Salah asumsi kapasitas Xendit untuk kartu asing/QRIS cross-border di akun produksi | Perlu konfirmasi eksplisit ke account manager Xendit sebelum go-live (BOOKING-FLOW.md §11 poin 1) — **belum dikonfirmasi** |
| Kebijakan refund belum final saat fitur sudah dibangun | Skema `refunds` sudah menampung apa pun angkanya nanti; test ditulis dengan asumsi sementara dan wajib direvisi begitu angka final ada (TESTING-STRATEGY.md §7) |

---

## 12. Konsolidasi Semua Keputusan Terbuka (dari 6 dokumen)

Ini adalah **satu tempat** berisi semua hal yang masih menunggu keputusan pemilik, dikumpulkan dari seluruh dokumen supaya tidak ada yang terlewat sebelum implementasi dikunci:

| # | Keputusan terbuka | Kategori | Sumber |
|---|---|---|---|
| 1 | Angka kebijakan refund: persentase (penuh/sebagian), jendela waktu H- sebelum check-in, siapa menanggung biaya MDR Xendit — **mekanisme sudah dibangun** (`App\Support\RefundPolicy`, Tahap 7) dengan tier default sementara (H-7+ 100%, H-3..6 50%, H-1..2 25%, H-0/lewat 0%, MDR ditanggung KOOKA), admin bisa override manual per kasus; keputusan pemilik masih menentukan ANGKA FINAL, bukan mekanismenya | Kebijakan bisnis | ERD.md §13, BOOKING-FLOW.md §11, ADMIN-PANEL.md §8, memori `kooka-refund-deferred` |
| 2 | Apakah `bookings.status` langsung berubah ke `cancel_requested` saat tamu submit request, atau tetap diam sampai admin memutuskan | Desain UX/status | API-CONTRACT.md §7, ERD.md §13 |
| 3 | Sumber tanggal hari libur/musiman untuk `price_overrides` — manual (rekomendasi) atau perlu integrasi kalender otomatis nanti | Kebijakan operasional | ERD.md §13, ADMIN-PANEL.md §8 |
| 4 | Aktivasi kartu asing & QRIS cross-border di akun Xendit produksi — otomatis aktif atau perlu pengajuan ke account manager | Konfirmasi vendor | BOOKING-FLOW.md §11 |
| 5 | Daftar mata uang tampilan yang didukung — tetap IDR/USD/SGD/AUD atau tambah (EUR/JPY/MYR, mengingat QRIS cross-border mencakup Jepang/Malaysia) | Scope kecil | BOOKING-FLOW.md §11 |
| 6 | Apakah field "negara asal tamu" wajib diisi di form booking | Desain form | BOOKING-FLOW.md §11 |
| 7 | 2FA dibangun sejak tahap awal atau menyusul di tahap 13 | Prioritas implementasi | ADMIN-PANEL.md §8 |
| 8 | Siapa yang akan menempati role Front Desk/Finance/Cleaning Staff dalam waktu dekat — memengaruhi urgensi seed akun role sungguhan vs Owner dulu | Kepegawaian/operasional | ADMIN-PANEL.md §8 |
| 9 | Set ikon final produksi (lepas dari emoji) | Desain visual, kecil | DESIGN-SYSTEM.md §9 |
| 10 | Dark mode untuk panel admin (situs publik tidak) | Desain visual, kecil | DESIGN-SYSTEM.md §9 |
| 11 | Perlu style guide visual terpisah (Figma) di luar dokumen kode | Proses desain | DESIGN-SYSTEM.md §9 |
| 12 | Pest vs PHPUnit murni untuk test suite | Tooling | TESTING-STRATEGY.md §9 |
| 13 | Target coverage test (angka minimum atau cukup area kritis selalu tercakup) | Tooling | TESTING-STRATEGY.md §9 |
| 14 | Browser/e2e test (Dusk) dibangun sekarang atau ditunda | Tooling | TESTING-STRATEGY.md §9 |
| 15 | Environment staging terpisah untuk load test konkurensi | Infrastruktur | TESTING-STRATEGY.md §9 |
| 16 | Jendela retensi log teknis (berapa hari file log per jam disimpan sebelum dihapus otomatis) | Infrastruktur/ops | RENCANA-TEKNIS.md §12.4 |

**Catatan penting**: poin 1–8 adalah keputusan bisnis/operasional yang memengaruhi *nilai* data (angka refund, urutan implementasi), bukan *skema* — pengembangan tidak perlu berhenti menunggu semuanya, karena skema database sudah menampung semua kemungkinan. Poin 9–15 adalah keputusan kecil/tooling yang bisa diputuskan kapan saja tanpa memengaruhi arah proyek. Tidak ada satu pun poin di atas yang membatalkan atau mengubah skema yang sudah dirancang di ERD.md.

---

## 13. Indeks Dokumen Proyek

| Dokumen | Isi |
|---|---|
| [RENCANA-TEKNIS.md](./RENCANA-TEKNIS.md) | Stack, arsitektur modular monolith, skema inti, alur pembayaran, milestone awal |
| [AVAILABILITY.md](./AVAILABILITY.md) | Model inventaris per jenis unit, anti-double-booking, hold+expiry |
| [BOOKING-FLOW.md](./BOOKING-FLOW.md) | Alur booking end-to-end, multi-currency, harga dinamis, mekanisme refund |
| [DESIGN-SYSTEM.md](./DESIGN-SYSTEM.md) | Token desain visual (warna/tipografi/komponen), panduan tema panel admin |
| [ADMIN-PANEL.md](./ADMIN-PANEL.md) | System design panel Filament: navigasi, resource, role & permission matrix, workflow |
| [ERD.md](./ERD.md) | Skema database konsolidasi — rujukan tunggal untuk migration |
| [API-CONTRACT.md](./API-CONTRACT.md) | Kontrak endpoint publik (availability, booking, lookup, cancel-request, webhook) |
| [TESTING-STRATEGY.md](./TESTING-STRATEGY.md) | Strategi test, fokus konkurensi booking & idempotensi webhook |
| [IMPLEMENTATION-PLAN.md](./IMPLEMENTATION-PLAN.md) | Urutan eksekusi konkret 12 tahap (0–11), dari setup sampai deployment, termasuk titik MVP |
| **PRD.md (dokumen ini)** | Konsolidasi ringkas seluruh keputusan — sanity check sebelum implementasi |
| `database/sql/` | Migration PostgreSQL siap pakai (22 file + README + rollback) |
| `database/migrations/` | Versi Laravel PHP dari migration yang sama (dipertahankan sebagai alternatif) |

---

*Dokumen ini adalah rujukan ringkas — untuk detail teknis penuh, selalu kembali ke dokumen sumber masing-masing di atas. Kalau ada keputusan di §12 yang berubah, update dokumen sumbernya dulu, baru sinkronkan tabel di sini.*
