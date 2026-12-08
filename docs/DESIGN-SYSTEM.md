# Design System — KOOKA Residence Surabaya

> Sumber kebenaran token: [`css/style.css`](../css/style.css) pada prototipe. Dokumen ini mendokumentasikan sistem desain yang **sudah ada dan terbukti** di prototipe, supaya konsisten dipakai di versi produksi (situs publik Blade/Inertia) **dan** panel admin Filament.
> **Revisi (v2):** menambahkan pola komponen harga diskon/musiman (§3.2.1), terkait fitur `price_overrides` di [ERD.md](./ERD.md).
> Status: draft untuk disepakati.

---

## 1. Filosofi

Tema: **cozy, peaceful, natural** — kesan guesthouse/villa yang tenang, hangat, dekat dengan alam. Palet hijau sage + krem dipilih agar terasa "homey" dan berbeda dari kesan hotel-chain yang dingin/kaku. Font judul serif (Cormorant Garamond) memberi sentuhan elegan-organik; font isi sans-serif (Inter) menjaga keterbacaan di layar kecil dan tabel data.

**Prinsip:**
1. **Satu sumber token** — semua warna/font/spacing didefinisikan sebagai CSS custom properties di `:root`, dipakai ulang di semua komponen. Jangan hardcode hex baru di tempat lain.
2. **Konsisten lintas permukaan** — situs publik, halaman booking, dan (nanti) panel admin memakai token yang sama, bukan dua sistem desain terpisah.
3. **Aksesibel dulu, dekoratif kedua** — kontras warna dicek (§7), status pakai warna semantik (ok/danger), bukan sekadar estetika.

---

## 2. Design Tokens

### 2.1 Warna

| Token | Hex | Peran |
|---|---|---|
| `--sage-900` | `#2f3d31` | Warna teks judul, footer bg, elemen paling gelap/pekat |
| `--sage-700` | `#45593f` | **Warna primer** — tombol utama, header aktif, brand mark |
| `--sage-600` | `#5c7150` | Aksen sedang — border aktif, ikon, teks link hover |
| `--sage-500` | `#7a9466` | Fokus ring, hover state lebih terang |
| `--sage-300` | `#b7c9a8` | Border netral pada elemen terpilih/hover ringan |
| `--sage-100` | `#e7eede` | Background lembut (badge, ikon bulat, highlight terpilih) |
| `--cream-50` | `#faf7f0` | **Background utama** situs (bukan putih polos) |
| `--cream-100` | `#f3ede1` | Section alternating (`.section--tint`), tab bg |
| `--cream-200` | `#e9dfca` | Border form/input, divider putus-putus |
| `--sand` | `#c9a87a` | Aksen hangat — harga menu, tombol sekunder, garis dekoratif |
| `--sand-dark` | `#a9824f` | Hover state untuk elemen `--sand` |
| `--ink` | `#2b2a26` | Warna teks body default |
| `--muted` | `#6f6a60` | Teks sekunder/deskripsi |
| `--white` | `#ffffff` | Card/panel background |
| `--danger` | `#b3534a` | Error, hapus, status batal |
| `--ok` | `#4f8a52` | Sukses, status lunas/selesai |

**Warna status booking** (dipetakan dari token di atas, dipakai konsisten di situs publik & admin):

| Status | Warna | Token |
|---|---|---|
| `hold` / pending | Sand / kuning-hangat | `--sand-dark` |
| `paid` / `confirmed` | Hijau | `--ok` |
| `checked_in` | Sage pekat | `--sage-700` |
| `expired` / `cancelled` | Merah | `--danger` |
| `cancel_requested` | Sand dengan badge outline | `--sand-dark` + border |

### 2.2 Tipografi

| Token | Font stack | Dipakai untuk |
|---|---|---|
| `--font-head` | `"Cormorant Garamond", "Playfair Display", Georgia, serif` | Semua heading (h1–h4), harga, angka besar |
| `--font-body` | `"Inter", "Segoe UI", system-ui, sans-serif` | Body text, form, navigasi, label, tabel data |

Skala heading (fluid, `clamp()` supaya responsif tanpa breakpoint tambahan):

| Elemen | Ukuran |
|---|---|
| `h1` | `clamp(2.4rem, 5.5vw, 4.2rem)` |
| `h2` | `clamp(1.9rem, 4vw, 2.9rem)` |
| `h3` | `clamp(1.3rem, 2.4vw, 1.7rem)` |
| `.section-eyebrow` | `.76rem`, uppercase, letter-spacing `.22em` — label kecil di atas heading section |

> **Catatan untuk admin panel**: layar admin padat data (tabel, form panjang) — heading serif tetap dipakai untuk judul halaman/branding, tapi **hindari serif pada angka di tabel** (harga, tanggal) demi keterbacaan; gunakan `--font-body` untuk seluruh isi tabel Filament, hanya logo/judul panel yang pakai `--font-head`.

### 2.3 Spacing, radius, shadow

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `--r-sm` | `8px` | Input, gambar kecil |
| `--r-md` | `14px` | Card menengah (loc-card, room-pick, cart image) |
| `--r-lg` | `24px` | Card besar (room-card, panel, summary, gambar hero) |
| `--shadow-sm` | `0 2px 10px rgba(47,61,49,.08)` | Card default |
| `--shadow-md` | `0 12px 32px rgba(47,61,49,.14)` | Card hover / elemen mengambang (summary sticky) |
| `--maxw` | `1180px` | Lebar maksimum container |
| `--header-h` | `76px` | Tinggi header fixed — dipakai ulang untuk `scroll-padding-top`, sticky offset |

Border-radius **selalu** dari token di atas — tidak ada radius ad-hoc di komponen baru.

---

## 3. Komponen Inti

### 3.1 Tombol (`.btn`)

| Varian | Kelas | Kapan dipakai |
|---|---|---|
| Primer | `.btn--primary` | Aksi utama (Booking Sekarang, Bayar, Submit) |
| Ghost | `.btn--ghost` | Aksi sekunder di atas background terang |
| Sand | `.btn--sand` | Aksi hangat/aksen (CTA promosi, tombol WA) |
| Modifier | `.btn--block`, `.btn--lg` | Full-width / ukuran besar (form panel, mobile) |

Bentuk pil (`border-radius: 999px`), transisi `.22s ease`, hover mengangkat elemen (`translateY(-2px)`) + shadow — pola ini konsisten di semua CTA.

### 3.2 Kartu (card)

Semua varian kartu berbagi pola: background putih, `--r-lg`/`--r-md`, `--shadow-sm` default → `--shadow-md` saat hover, transform `translateY` tipis.

- **`.room-card`** — katalog kamar/layanan: media 3:2, tag pill di pojok, harga besar pakai `--font-head`.
- **`.menu-item`** — baris menu horizontal (gambar 92×92 + body).
- **`.loc-card`** — info lokasi, ikon + teks, center-align.
- **`.form-card` / `.panel`** — wadah form (kontak, langkah booking).
- **`.summary`** — card sticky ringkasan booking, shadow lebih tegas (`--shadow-md`) karena "mengambang" di atas konten.

#### 3.2.1 Harga diskon/musiman (BARU — terkait `price_overrides`, ERD.md §2)

Saat sebuah kamar/layanan punya diskon aktif (`show_strikethrough = true`), tampilan `.price` di dalam `.room-card__foot` diperluas:

```html
<div class="price price--discount">
  <span class="price__original">Rp 800.000</span>
  <b class="price__final">Rp 650.000</b>
  <span class="unit-pill promo-pill">Promo 17 Agustus</span>
</div>
```

- `.price__original` — ukuran lebih kecil dari `b` biasa, warna `--muted`, `text-decoration: line-through`.
- `.price__final` — tetap pakai gaya `.price b` yang sudah ada (`--font-head`, `1.5rem`, `--sage-900`) supaya harga aktif tetap paling menonjol.
- `.promo-pill` — varian warna dari `.unit-pill` (§3.3) memakai `--sand`/`--sand-dark` supaya terasa "promosi", bukan sekadar info netral.

**Untuk harga musiman/hari libur yang lebih mahal** (`show_strikethrough = false`): **tidak** memakai pola coret ini — cukup tampilkan `.price` normal (harga saat itu), opsional tambahkan `.unit-pill` kecil berlabel nama periode (mis. "Harga Malam Tahun Baru") tanpa nuansa "hemat", supaya tidak menyesatkan tamu seolah-olah sedang diskon padahal lebih mahal dari biasanya.

### 3.3 Badge & pill

| Kelas | Fungsi |
|---|---|
| `.status-pill` | Status booking (warna dinamis sesuai §2.1) |
| `.unit-pill` | Penanda satuan (per malam/jam/hari/sesi) |
| `.xendit-badge` | Penanda "dibayar aman via Xendit" di panel pembayaran |
| `.menu-tag` | Tag diet/kategori menu |
| `.room-card__tag` | Tag tipe kamar di atas gambar |
| `.promo-pill` | Label promo/diskon (§3.2.1), varian warna `--sand`/`--sand-dark` dari `.unit-pill` |

Semua badge: pill shape, font `.7–.85rem`, `font-weight: 600`.

### 3.4 Form

Input/select/textarea berbagi gaya: tinggi `48px`, border `1.5px solid --cream-200`, radius `--r-sm`, fokus → border `--sage-500` + ring `rgba(122,148,102,.18)`. Select punya custom arrow SVG bertema sage. Pola ini **wajib** dipertahankan di form admin (Filament form input custom styling) supaya tidak terasa seperti "aplikasi lain" saat admin berpindah dari situs publik ke panel.

### 3.5 Navigasi & header

- Header fixed, blur background (`backdrop-filter`), shadow muncul saat scroll (`.header.scrolled`).
- **Language toggle** (`.lang-toggle`) dan **currency select** (`.currency-select`) — pola pill/segmented yang sama dipakai ulang untuk toggle lain (mis. filter status di admin, `.bk-tabs` di halaman booking).
- Mobile: hamburger (`.nav-toggle`) → dropdown penuh lebar di bawah header.

### 3.6 Komponen spesifik halaman Booking

- **Steps indicator** (`.steps`, `.step`, `.step__num`) — lingkaran nomor, warna abu→sage (aktif)→hijau (selesai). Pola ini cocok direplikasi untuk **status workflow di admin** (mis. tahap persetujuan pembatalan).
- **Room/service picker** (`.room-pick`) — baris pilihan dengan border highlight saat `.selected` (background `--sage-100`, border `--sage-600`) — pola "selected state" ini dipakai ulang di banyak tempat (payment method picker, dsb).
- **Payment method** (`.pay-method`) — identik polanya dengan room-pick, konsisten secara sengaja.
- **QRIS / success box** (`.qris-box`, `.success-box`) — kotak dashed border untuk kode QR, ikon besar + kode monospace untuk konfirmasi.
- **Spinner** (`.spinner`) — loading state saat menunggu status webhook.

### 3.7 Footer & elemen mengambang

- Footer gelap (`--sage-900`) sebagai penutup — kontras dengan body cream, dipakai juga sebagai warna sidebar admin (§8).
- **WA float button** — tombol bulat hijau WhatsApp asli (`#25d366`, warna brand pihak ketiga, sengaja **tidak** memakai token internal karena harus dikenali sebagai WhatsApp).

---

## 4. Ikonografi & Citra

- Ikon: emoji/unicode sederhana di prototipe (untuk kecepatan); versi produksi disarankan migrasi ke set ikon konsisten (mis. Lucide/Heroicons, ukuran 20–24px, `stroke-width` seragam) agar tidak bergantung render emoji per-OS.
- Gambar: rasio tetap per konteks (`3:2` kartu kamar, `4:3` split about, `3:2` summary) — **selalu** `object-fit: cover` + radius token, tidak pernah gambar mentah tanpa crop konsisten.
- Foto bertema natural/hangat (kayu, hijau, cahaya alami) selaras palet — hindari foto dengan warna dominan yang bentrok (biru tajam, neon).

---

## 5. Responsif

Breakpoint: `920px` (tablet — nav jadi hamburger, grid 2 kolom jadi 1), `520px` (mobile kecil — grid form 1 kolom, tombol hero full-width). Prinsip: **mobile-first di isi, desktop-first di kode** (base style untuk desktop, override di media query untuk kecil) — konsisten dengan `style.css` saat ini. Dashboard admin Filament mengikuti breakpoint bawaan Filament (Tailwind), tidak perlu dipaksakan sama persis, tapi tetap pakai warna token yang sama.

---

## 6. Motion

- Transisi standar: `.2s`–`.4s ease` untuk hover/fokus.
- **Reveal on scroll** (`[data-reveal]`): fade + translateY 26px → posisi normal, dipakai di section situs publik. **Tidak** dipakai di panel admin (UI data harus terasa instan, bukan animasi masuk berulang).
- Hover kartu: `translateY(-3px)` sampai `-6px` tergantung ukuran kartu, dikombinasi shadow naik satu tingkat.

---

## 7. Aksesibilitas

- Kontras `--ink` (#2b2a26) di atas `--cream-50` (#faf7f0) dan `--sage-700` di atas `--cream-50` — perlu **diverifikasi otomatis** (mis. axe/Lighthouse) saat migrasi ke Blade, terutama teks `--muted` (#6f6a60) di atas putih yang paling berisiko mepet AA.
- Warna status (ok/danger) **tidak boleh** jadi satu-satunya penanda — selalu sertai label teks/ikon (mis. bukan cuma titik merah, tapi "Dibatalkan").
- Focus ring pada input (`box-shadow` sage) harus tetap terlihat jelas — jangan dihilangkan demi estetika.
- Form wajib label eksplisit (`<label>`), bukan hanya placeholder — sudah konsisten di prototipe.

---

## 8. Penerapan ke Panel Admin (Filament)

Filament memisahkan "warna" jadi palet 11-shade per slot (`primary`, `success`, `warning`, `danger`, `info`, `gray`) yang lalu dipetakan otomatis ke background/teks/hover dengan kontras WCAG terjaga (Filament menghitung shade yang dipakai, bukan kita tentukan manual per komponen).

### 8.1 Registrasi warna brand

Cara paling sederhana — generate palet dari hex token yang sudah ada (`FilamentColor::register` menerima hex langsung dan membuat 11 shade otomatis):

```php
use Filament\Support\Facades\FilamentColor;

FilamentColor::register([
    'primary' => '#45593f', // --sage-700
    'success' => '#4f8a52', // --ok
    'danger'  => '#b3534a', // --danger
    'warning' => '#c9a87a', // --sand
    'gray'    => '#6f6a60', // dekat --muted, dasar utk neutral shades
]);
```

Dipanggil dari `boot()` service provider (mis. `AdminPanelProvider`). *(Catatan versi: API `FilamentColor::register()` + `Color::hex()`/string hex ini stabil sejak Filament 3.x hingga versi stabil terkini 5.x per Juli 2026.)*

### 8.2 Font & branding panel

- Set font panel ke `Inter` (samakan dengan `--font-body`) via konfigurasi panel (`->font('Inter')` atau custom Tailwind theme) — **jangan** pakai Cormorant Garamond untuk body admin (§2.2).
- Logo panel: gunakan logo KOOKA yang sama dengan situs publik (`brand__logo`), background sidebar gelap `--sage-900` supaya logo (putih/transparan) kontras — cocok dengan footer situs publik yang juga `--sage-900`.
- Sidebar/topbar admin memakai `--sage-900` sebagai warna gelap khas brand, bukan default gray Filament — memberi kesan "masih KOOKA" walau tampilannya dashboard data-dense.

### 8.3 Governance token

**Satu arah sinkronisasi**: token visual (warna/font) didefinisikan **sekali** di `css/style.css` situs publik → diturunkan manual ke `FilamentColor::register()` saat setup panel. Kalau nanti warna brand berubah, urutan update: `style.css` dulu → dokumen ini (§2.1) → provider Filament. Jangan sebaliknya.

---

## 9. Yang Masih Perlu Diputuskan

1. Set ikon final untuk produksi (lepas dari emoji) — Lucide/Heroicons atau lainnya?
2. Apakah dark mode dipertimbangkan untuk panel admin (Filament mendukung dark mode bawaan) — situs publik saat ini tidak punya varian gelap.
3. Perlu tidaknya style guide visual terpisah (Figma) di luar dokumen kode ini, untuk kebutuhan revisi desain oleh pihak ketiga.

---

*Dokumen ini melengkapi [RENCANA-TEKNIS.md](./RENCANA-TEKNIS.md) (arsitektur) dan menjadi rujukan bersama [ADMIN-PANEL.md](./ADMIN-PANEL.md) (system design admin) untuk bagian tampilan/branding panel.*
