<?php

namespace Tests\Feature\Availability;

use App\Models\Room;
use App\Models\StayInventory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * TESTING-STRATEGY.md §4.1 pendekatan A — dua proses PHP BENAR-BENAR
 * terpisah menembak AvailabilityService::reserve() bersamaan untuk slot
 * terakhir, membuktikan guarded UPDATE/lockForUpdate (AVAILABILITY.md
 * §5.1-5.2) sungguhan mencegah dua transaksi konkuren sama-sama lolos —
 * ini adalah kriteria "Selesai" Tahap 4 di IMPLEMENTATION-PLAN.md.
 *
 * SENGAJA TIDAK memakai RefreshDatabase: trait itu membungkus test dalam
 * SATU transaksi (dan/atau DB `:memory:` yang terisolasi per-proses) —
 * proses worker yang di-spawn perlu melihat DATABASE FILE YANG SAMA dengan
 * proses test utama, jadi test ini mengelola sendiri file SQLite sementara.
 */
class AvailabilityConcurrencyTest extends TestCase
{
    private string $dbPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dbPath = database_path('testing_concurrency_'.uniqid().'.sqlite');
        touch($this->dbPath);

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->dbPath,
            // Lihat catatan panjang di tests/Support/reserve_worker.php —
            // sama-sama dinaikkan di sini supaya konsisten.
            'database.connections.sqlite.busy_timeout' => 5000,
            'database.connections.sqlite.journal_mode' => 'wal',
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        @unlink($this->dbPath);

        parent::tearDown();
    }

    /** TESTING-STRATEGY.md §4.2 skenario #1. */
    public function test_only_one_of_two_parallel_reservations_succeeds_for_the_last_slot(): void
    {
        $room = Room::create([
            'type' => 'concurrency_test_room',
            'name_id' => 'Test Room', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-',
            'price_idr' => 100000, 'capacity' => 2, 'beds' => 1,
            'default_units' => 1, 'active' => true,
        ]);

        // Hanya 1 unit tersisa untuk tanggal ini.
        StayInventory::create([
            'room_type_id' => $room->id,
            'date' => '2026-09-01',
            'units_total' => 1,
            'units_booked' => 0,
        ]);

        $items = json_encode([[
            'bookable_type' => 'room',
            'bookable_id' => $room->id,
            'checkin' => '2026-09-01',
            'checkout' => '2026-09-02',
            'qty' => 1,
        ]]);

        [$processA, $processB] = $this->spawnTwoReserveWorkers($items);

        $resultA = json_decode($processA->getOutput(), true);
        $resultB = json_decode($processB->getOutput(), true);

        $successCount = (int) ($resultA['success'] ?? false) + (int) ($resultB['success'] ?? false);

        $this->assertSame(1, $successCount, sprintf(
            'Expected exactly one success. A: %s (err: %s) | B: %s (err: %s)',
            $processA->getOutput(), $processA->getErrorOutput(),
            $processB->getOutput(), $processB->getErrorOutput(),
        ));

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $final = StayInventory::where('room_type_id', $room->id)->where('date', '2026-09-01')->first();
        $this->assertSame(1, $final->units_booked, 'units_booked harus tepat +1, bukan +2 (double-booking).');
    }

    /**
     * TESTING-STRATEGY.md §4.2 skenario #8 — dua reservasi multi-item yang
     * SAMA-SAMA memesan dua tipe kamar berbeda, tapi dengan urutan ITEM
     * terbalik satu sama lain, tidak boleh deadlock/timeout. Urutan lock
     * yang konsisten (AvailabilityService::buildLockPlan(), diurutkan by
     * bookable_type+id+date) adalah yang mencegah ini.
     */
    public function test_reverse_order_multi_item_reservations_do_not_deadlock(): void
    {
        $roomA = Room::create([
            'type' => 'deadlock_room_a', 'name_id' => 'Room A', 'name_en' => 'Room A',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 100000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 5, 'active' => true,
        ]);
        $roomB = Room::create([
            'type' => 'deadlock_room_b', 'name_id' => 'Room B', 'name_en' => 'Room B',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 100000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 5, 'active' => true,
        ]);

        // Cukup stok untuk keduanya — fokus test ini BUKAN availability,
        // tapi memastikan tidak ada deadlock lock antar 2 proses.
        $itemsForward = json_encode([
            ['bookable_type' => 'room', 'bookable_id' => $roomA->id, 'checkin' => '2026-09-10', 'checkout' => '2026-09-11', 'qty' => 1],
            ['bookable_type' => 'room', 'bookable_id' => $roomB->id, 'checkin' => '2026-09-10', 'checkout' => '2026-09-11', 'qty' => 1],
        ]);
        $itemsReversed = json_encode([
            ['bookable_type' => 'room', 'bookable_id' => $roomB->id, 'checkin' => '2026-09-10', 'checkout' => '2026-09-11', 'qty' => 1],
            ['bookable_type' => 'room', 'bookable_id' => $roomA->id, 'checkin' => '2026-09-10', 'checkout' => '2026-09-11', 'qty' => 1],
        ]);

        $workerScript = base_path('tests/Support/reserve_worker.php');
        $php = (new \Symfony\Component\Process\PhpExecutableFinder)->find() ?: PHP_BINARY;

        $processA = new Process([$php, $workerScript, $this->dbPath, $itemsForward]);
        $processB = new Process([$php, $workerScript, $this->dbPath, $itemsReversed]);

        $processA->setTimeout(10);
        $processB->setTimeout(10);

        $processA->start();
        $processB->start();
        $processA->wait();
        $processB->wait();

        $resultA = json_decode($processA->getOutput(), true);
        $resultB = json_decode($processB->getOutput(), true);

        // Tidak boleh timeout DAN tidak boleh error selain "insufficient" —
        // dengan stok 5 unit masing-masing tipe, keduanya harus sukses.
        $this->assertTrue($processA->isSuccessful(), 'Proses A gagal/timeout: '.$processA->getErrorOutput());
        $this->assertTrue($processB->isSuccessful(), 'Proses B gagal/timeout: '.$processB->getErrorOutput());
        $this->assertTrue($resultA['success'] ?? false, 'A seharusnya sukses (stok cukup): '.$processA->getOutput());
        $this->assertTrue($resultB['success'] ?? false, 'B seharusnya sukses (stok cukup): '.$processB->getOutput());
    }

    /** @return array{0: Process, 1: Process} */
    private function spawnTwoReserveWorkers(string $itemsJson): array
    {
        $workerScript = base_path('tests/Support/reserve_worker.php');
        $php = (new \Symfony\Component\Process\PhpExecutableFinder)->find() ?: PHP_BINARY;

        $processA = new Process([$php, $workerScript, $this->dbPath, $itemsJson]);
        $processB = new Process([$php, $workerScript, $this->dbPath, $itemsJson]);
        $processA->setTimeout(10);
        $processB->setTimeout(10);

        // start() keduanya DULU (async, non-blocking) sebelum wait() SATU
        // PUN — supaya benar-benar tertembak bersamaan, bukan berurutan.
        $processA->start();
        $processB->start();
        $processA->wait();
        $processB->wait();

        return [$processA, $processB];
    }
}
