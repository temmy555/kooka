<?php

// Worker proses TERPISAH untuk AvailabilityConcurrencyTest (TESTING-STRATEGY.md
// §4.1 pendekatan A) — sengaja BUKAN dijalankan lewat phpunit/artisan test,
// supaya benar-benar jadi proses OS terpisah dengan koneksi DB-nya sendiri,
// bukan simulasi dalam satu proses. Dipanggil sebagai:
//   php reserve_worker.php <path-sqlite> <json-items>
// Mencetak SATU baris JSON ke stdout: {"success": bool, ...}.

require __DIR__.'/../../vendor/autoload.php';

$dbPath = $argv[1] ?? null;
$itemsJson = $argv[2] ?? null;

if (! $dbPath || ! $itemsJson) {
    fwrite(STDOUT, json_encode(['success' => false, 'reason' => 'bad_args']));
    exit(1);
}

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// PAKSA sqlite ke file yang sama dengan proses test utama, TERLEPAS dari
// DB_CONNECTION di .env lokal (produksi KOOKA pakai pgsql) — worker ini
// tidak lewat phpunit.xml sama sekali, jadi harus dipaksa manual di sini.
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => $dbPath,
    // SQLite hanya izinkan SATU writer pada satu waktu — tanpa busy_timeout,
    // proses kedua yang kebetulan minta lock persis saat proses lain sedang
    // menulis langsung dapat "database is locked" alih-alih menunggu sebentar
    // (beda dari Postgres yang jadi acuan desain AVAILABILITY.md §5.1, yang
    // secara wajar meng-antre-kan transaksi). Ini murni keterbatasan SQLite
    // di test, BUKAN bug locking di AvailabilityService — dinaikkan ke 5
    // detik supaya dua proses worker yang sengaja ditembak nyaris bersamaan
    // (tujuan test ini) saling menunggu, bukan gagal karena kalah start.
    'database.connections.sqlite.busy_timeout' => 5000,
    // WAL jauh lebih toleran terhadap penulis konkuren dibanding mode
    // rollback-journal default SQLite (yang mengunci seluruh file lebih
    // agresif) — mengurangi false-positive "database is locked" di test ini
    // meski busy_timeout sudah dinaikkan.
    'database.connections.sqlite.journal_mode' => 'wal',
]);
Illuminate\Support\Facades\DB::purge('sqlite');
Illuminate\Support\Facades\DB::reconnect('sqlite');

$items = json_decode($itemsJson, true);

try {
    app(App\Services\AvailabilityService::class)->reserve($items);
    fwrite(STDOUT, json_encode(['success' => true]));
} catch (App\Exceptions\AvailabilityException $e) {
    fwrite(STDOUT, json_encode(['success' => false, 'reason' => 'insufficient', 'details' => $e->details]));
} catch (Throwable $e) {
    fwrite(STDOUT, json_encode(['success' => false, 'reason' => 'error', 'message' => $e->getMessage()]));
}
