# Panduan Deploy ke Hostinger Shared Hosting

> Disusun berdasarkan stack: Laravel 13 · PHP 8.3 · MySQL (shared hosting tidak ada PostgreSQL) · File driver (shared hosting tidak ada Redis)

---

## Daftar Isi

1. [Perbedaan environment shared hosting vs lokal](#1-perbedaan-environment)
2. [Persiapan di mesin lokal](#2-persiapan-lokal)
3. [Setup Hostinger (hPanel)](#3-setup-hostinger)
4. [Upload project & struktur direktori](#4-upload--struktur-direktori)
5. [Konfigurasi .env production](#5-env-production)
6. [Perintah post-upload via SSH](#6-perintah-post-upload-via-ssh)
7. [Cron job untuk scheduler](#7-cron-job)
8. [Update Xendit webhook URL](#8-xendit-webhook)
9. [Checklist akhir sebelum go-live](#9-checklist-akhir)

---

## 1. Perbedaan Environment

| Hal | Lokal | Hostinger Shared |
|-----|-------|-----------------|
| Database | PostgreSQL | **MySQL/MariaDB** |
| Redis | Docker Redis | **Tidak tersedia → ganti ke `file`/`database` driver** |
| Document root | `public/` | `public_html/` |
| PHP version | 8.3/8.4 | Pilih **8.3** di hPanel → PHP Manager |
| Long-running process | `php artisan queue:work` | Tidak tersedia → gunakan `QUEUE_CONNECTION=sync` |
| Scheduler | Terminal lokal | Cron job di hPanel |

**Good news**: Semua migrasi project ini sudah pakai Laravel Blueprint (bukan raw SQL Postgres), jadi **100% compatible dengan MySQL** tanpa perubahan kode.

---

## 2. Persiapan di Mesin Lokal

### 2a. Build Vite assets (WAJIB)

Shared hosting tidak punya Node.js, jadi build harus dilakukan di lokal sebelum upload.

```bash
cd /path/ke/kooka
npm install
npm run build
```

Hasil build ada di `public/build/` — folder ini wajib ikut di-upload.

### 2b. Pastikan tidak ada cache config yang stale

```bash
php artisan optimize:clear
```

### 2c. File yang TIDAK perlu di-upload

Buat `.deployignore` mental — item-item ini tidak perlu ada di server:

```
node_modules/          # Tidak dipakai di server (sudah build)
.env                   # Dibuat manual di server
storage/logs/*.log     # Log lokal
storage/framework/cache/data/*
storage/framework/sessions/*
storage/framework/views/*
vendor/                # Di-generate ulang via composer install di server
```

---

## 3. Setup Hostinger (hPanel)

### 3a. PHP Version

1. Masuk **hPanel → PHP → PHP Version**
2. Pilih **PHP 8.3** (versi minimum Laravel 13)
3. Aktifkan ekstensi berikut (sebagian besar sudah aktif by default):
   - `pdo_mysql` ✅
   - `mbstring` ✅
   - `openssl` ✅
   - `tokenizer` ✅
   - `xml` ✅
   - `ctype` ✅
   - `json` ✅
   - `bcmath` ✅
   - `fileinfo` ✅
   - `gd` ✅ (untuk resize gambar jika perlu)
   - `intl` ✅ **WAJIB** — tanpa ini, halaman admin yang punya kolom money/date formatter akan 500. Biasanya sudah aktif, cek di PHP Extensions.
   - `zip` ✅

### 3b. Buat Database MySQL

1. **hPanel → Databases → MySQL Databases**
2. Buat database baru, catat:
   - Database name (format: `u123456789_kooka`)
   - Username (format: `u123456789_kooka`)
   - Password (simpan di tempat aman)
   - Host: `127.0.0.1` atau `localhost`

### 3c. Aktifkan SSH Access

1. **hPanel → Advanced → SSH Access**
2. Enable SSH, generate atau upload SSH key
3. Catat: host, port (biasanya 22 atau non-standard), username

> ⚠️ SSH tersedia di plan **Business ke atas**. Jika plan lebih rendah, gunakan hPanel File Manager + phpMyAdmin untuk langkah-langkah yang butuh command line.

---

## 4. Upload & Struktur Direktori

### Masalah: public_html vs public/

Hostinger memakai `public_html/` sebagai web root. Laravel memakai `public/` sebagai web root. Solusinya: **upload seluruh project ke folder di luar public_html**, lalu **isi public_html dari folder public/ project**.

### Struktur di server (target):

```
/home/u123456789/
├── public_html/          ← web root (isi dari kooka/public/)
│   ├── index.php         ← DIMODIFIKASI (lihat langkah 4b)
│   ├── .htaccess
│   ├── build/            ← hasil npm run build
│   ├── css/
│   ├── js/
│   ├── storage → ../kooka/storage/app/public  ← symlink (dibuat di langkah 6)
│   └── ...
└── kooka/                ← seluruh project Laravel (di luar web root)
    ├── app/
    ├── bootstrap/
    ├── config/
    ├── database/
    ├── resources/
    ├── routes/
    ├── storage/
    ├── vendor/           ← di-generate via composer install
    ├── .env              ← dibuat manual (langkah 5)
    └── ...
```

### 4a. Upload project

**Via FTP/SFTP** (FileZilla atau Cyberduck):
- Connect ke server Hostinger (SFTP, port SSH, username/password atau SSH key)
- Upload seluruh isi folder `kooka/` ke `/home/u123456789/kooka/`
- **Kecualikan**: `node_modules/`, `vendor/`, `.env`, `storage/logs/*.log`, `storage/framework/cache/data/*`, `storage/framework/views/*`

**Atau via Git (jika sudah ada remote repo)**:
```bash
# Di server (via SSH)
cd /home/u123456789
git clone https://github.com/username/kooka.git kooka
```

### 4b. Salin isi `public/` ke `public_html/`

Upload (atau copy via SSH) semua isi folder `public/` ke `public_html/`:

```bash
# Via SSH di server
cp -r /home/u123456789/kooka/public/. /home/u123456789/public_html/
```

### 4c. Edit `public_html/index.php`

Buka `public_html/index.php` dan ubah path-nya supaya menunjuk ke folder `kooka/`:

```php
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Maintenance mode check
if (file_exists($maintenance = __DIR__.'/../kooka/storage/framework/maintenance.php')) {
    require $maintenance;
}

// ↓ Ubah path ini
require __DIR__.'/../kooka/vendor/autoload.php';

// ↓ Ubah path ini
$app = require_once __DIR__.'/../kooka/bootstrap/app.php';

$app->handleRequest(Request::capture());
```

> **Catatan**: Baris yang perlu diubah hanya dua path yang pakai `__DIR__.'/../...'`. Sisanya tidak perlu diubah.

---

## 5. .env Production

Buat file `.env` baru di `/home/u123456789/kooka/.env` (JANGAN upload `.env` lokal):

```dotenv
APP_NAME="Kooka Residence Surabaya"
APP_ENV=production
APP_KEY=                          # ← dikosongkan dulu, akan di-generate di langkah 6
APP_DEBUG=false
APP_URL=https://kookaresidencesurabaya.com

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

APP_MAINTENANCE_DRIVER=file

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=error                   # production: error saja, bukan debug

# ─── Database: MySQL (bukan PostgreSQL) ───────────────────────────────────────
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u123456789_kooka      # ← ganti sesuai nama database Hostinger
DB_USERNAME=u123456789_kooka      # ← ganti
DB_PASSWORD=password_database     # ← ganti

# ─── Session / Cache / Queue: File (bukan Redis) ──────────────────────────────
SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=.kookaresidencesurabaya.com

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local

# Shared hosting tidak punya queue worker daemon.
# sync = job dijalankan langsung (inline) saat dipanggil — cukup untuk skala ini.
QUEUE_CONNECTION=sync

# File driver — tidak butuh Redis
CACHE_STORE=file

# ─── Mail (opsional, isi jika sudah setup email) ──────────────────────────────
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com      # atau SMTP provider lain
MAIL_PORT=465
MAIL_USERNAME=noreply@kookaresidencesurabaya.com
MAIL_PASSWORD=
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=noreply@kookaresidencesurabaya.com
MAIL_FROM_NAME="Kooka Residence Surabaya"

# ─── Xendit (PRODUCTION keys — ambil dari dashboard Xendit) ──────────────────
XENDIT_SECRET_KEY=xnd_production_xxxx
XENDIT_WEBHOOK_TOKEN=xxxx

# ─── WhatsApp (isi saat provider sudah dipilih) ───────────────────────────────
# WHATSAPP_PROVIDER=
# WHATSAPP_API_KEY=
# WHATSAPP_PHONE_NUMBER=
```

---

## 6. Perintah Post-Upload via SSH

SSH ke server Hostinger dulu:

```bash
ssh -p [PORT] u123456789@server_hostinger.com
cd /home/u123456789/kooka
```

### 6a. Install Composer dependencies

```bash
composer install --no-dev --optimize-autoloader
```

> Jika Composer tidak tersedia via SSH: upload folder `vendor/` dari lokal via FTP (lebih besar tapi tidak perlu Composer di server).

### 6b. Generate APP_KEY

```bash
php artisan key:generate
```

### 6c. Jalankan migrations

```bash
php artisan migrate --force
```

`--force` diperlukan karena `APP_ENV=production`.

### 6d. Buat symlink storage

```bash
php artisan storage:link
```

Ini membuat `public_html/storage → ../kooka/storage/app/public`.

> Jika gagal (permission): buat manual via SSH:
> ```bash
> ln -s /home/u123456789/kooka/storage/app/public /home/u123456789/public_html/storage
> ```

### 6e. Jalankan seeder

```bash
php artisan db:seed --force
```

Ini mengisi data awal: 4 roles, admin Owner pertama (placeholder password), rooms/services/menu items/content blocks/gallery items.

### 6f. Generate Shield permissions

```bash
php artisan shield:generate --all
```

### 6g. Buat akun Owner pertama (jika belum ada)

```bash
php artisan tinker
>>> App\Models\Admin::create([
...     'name' => 'Temmy Kurniawan',
...     'email' => 'itsolutionsurabaya1@gmail.com',
...     'password' => bcrypt('password_kuat_anda'),
... ])->assignRole('Owner');
>>> exit
```

### 6h. Cache config & routes (percepat production)

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> ⚠️ Setelah ini, perubahan pada file `.env` tidak akan terbaca sampai `php artisan config:clear` dijalankan lagi.

---

## 7. Cron Job

Jadwalkan Laravel Scheduler yang menjalankan `bookings:expire-holds` setiap menit.

**hPanel → Advanced → Cron Jobs**, tambahkan:

```
* * * * * /usr/local/bin/php /home/u123456789/kooka/artisan schedule:run >> /dev/null 2>&1
```

> Path `php` bisa berbeda di tiap server. Cek dengan: `which php` atau `php8.3` (sesuaikan dengan versi yang dipilih di PHP Manager). Kalau `/usr/local/bin/php` tidak ada, coba `/usr/bin/php`.

---

## 8. Xendit Webhook

### Update URL di dashboard Xendit

1. Login ke [dashboard.xendit.co](https://dashboard.xendit.co)
2. **Pengaturan → Developers → Webhook**
3. Ubah URL dari ngrok ke URL production:

```
https://kookaresidencesurabaya.com/api/webhooks/xendit
```

4. Pastikan menggunakan **Production mode** (bukan Test/Sandbox) jika sudah siap menerima pembayaran nyata.

### Test webhook dari Xendit dashboard

Setelah URL diupdate, gunakan fitur "Kirim Ulang" di Xendit Webhook Log untuk test bahwa webhook sampai dan diproses dengan benar.

---

## 9. Checklist Akhir

### Sebelum mengumumkan ke tamu

- [ ] `APP_DEBUG=false` di `.env`
- [ ] `APP_URL` sudah pakai domain/subdomain yang benar (dengan `https://`)
- [ ] `APP_ENV=production`
- [ ] Xendit keys sudah pakai **Production** keys (bukan Sandbox)
- [ ] Webhook URL di Xendit sudah diupdate ke domain production
- [ ] SSL aktif (Hostinger biasanya auto-SSL via Let's Encrypt di hPanel → SSL)
- [ ] Test booking end-to-end: buat booking → bayar via Xendit → status berubah jadi `paid`
- [ ] Test `/manage` (Kelola Pesanan): lookup booking berhasil
- [ ] Test admin panel `/admin/login`: login berhasil dengan akun Owner
- [ ] Cek apakah gambar catalog muncul (Storage symlink benar)
- [ ] Cek apakah foto bisa di-upload dari admin panel (disk `public`, bukan `local`)
- [ ] Cron job berjalan: buat booking → tunggu lebih dari `invoice_expires_at` → booking berubah jadi `expired`
- [ ] `php artisan intl:check` atau cek halaman `/admin/bookings` muncul tanpa error 500 (butuh ekstensi `intl`)

### Perintah maintenance berguna setelah deploy

```bash
# Setelah update kode
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Jika ada perubahan .env
php artisan config:clear
php artisan config:cache

# Lihat log error terbaru
tail -100 /home/u123456789/kooka/storage/logs/laravel.log
```

---

## Troubleshooting Umum

| Masalah | Kemungkinan Penyebab | Solusi |
|---------|---------------------|--------|
| White screen / 500 | `APP_DEBUG=true` sementara untuk lihat error | Cek `storage/logs/laravel.log` |
| "No application encryption key" | APP_KEY belum di-generate | `php artisan key:generate` |
| Halaman admin 500 pada kolom uang/tanggal | Ekstensi `intl` tidak aktif | Aktifkan `intl` di hPanel → PHP Extensions |
| Foto catalog tidak muncul | Storage symlink belum dibuat | Jalankan `php artisan storage:link` |
| Upload foto gagal / spinner tak berhenti | `upload_max_filesize` terlalu kecil | hPanel → PHP → PHP Configuration → `upload_max_filesize=50M`, `post_max_size=50M` |
| Booking tidak expired otomatis | Cron job belum aktif atau path `php` salah | Cek path php dengan `which php` di SSH |
| Xendit webhook tidak masuk | URL webhook di Xendit masih ngrok/lokal | Update di Xendit Dashboard → Webhooks |
| "SQLSTATE" MySQL error | Migrasi belum dijalankan | `php artisan migrate --force` |
| CSS/JS tidak muncul | Vite build belum di-upload atau `public/build/` tidak ada | Upload ulang folder `public/build/` |
