<?php

namespace Tests\Feature\Availability;

use App\Exceptions\AvailabilityException;
use App\Models\Admin;
use App\Models\Block;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCapacity;
use App\Models\StayInventory;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Skenario deterministik dari TESTING-STRATEGY.md §4.2 yang TIDAK butuh
 * proses paralel sungguhan (itu ada di AvailabilityConcurrencyTest) — ini
 * murni soal logika: rollback total, interval half-open, dan blokir admin.
 */
class AvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private AvailabilityService $availability;

    protected function setUp(): void
    {
        parent::setUp();
        $this->availability = app(AvailabilityService::class);
    }

    private function makeRoom(array $overrides = []): Room
    {
        return Room::create(array_merge([
            'type' => 'room_'.uniqid(),
            'name_id' => 'Kamar Test', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-',
            'price_idr' => 100000, 'capacity' => 2, 'beds' => 1,
            'default_units' => 2, 'active' => true,
        ], $overrides));
    }

    private function makeService(array $overrides = []): Service
    {
        return Service::create(array_merge([
            'name_id' => 'Layanan Test', 'name_en' => 'Test Service',
            'desc_id' => '-', 'desc_en' => '-',
            'unit' => 'hour', 'price_idr' => 50000, 'capacity' => 3,
            'active' => true,
        ], $overrides));
    }

    public function test_check_availability_treats_missing_rows_as_fully_available_without_creating_them(): void
    {
        $room = $this->makeRoom(['default_units' => 3]);

        $result = $this->availability->checkAvailability([[
            'bookable_type' => 'room', 'bookable_id' => $room->id,
            'checkin' => '2026-10-01', 'checkout' => '2026-10-03', 'qty' => 2,
        ]]);

        $this->assertTrue($result['available']);
        $this->assertSame(3, $result['items'][0]['remaining']);
        // Baca-saja: TIDAK boleh membuat baris (API-CONTRACT.md §2).
        $this->assertSame(0, StayInventory::count());
    }

    /** TESTING-STRATEGY.md §4.2 #3: malam tengah penuh -> seluruh booking gagal, tidak ada increment parsial. */
    public function test_reserve_fails_entirely_when_one_night_in_a_multi_night_stay_is_full(): void
    {
        $room = $this->makeRoom(['default_units' => 2]);

        StayInventory::create(['room_type_id' => $room->id, 'date' => '2026-10-10', 'units_total' => 2, 'units_booked' => 0]);
        StayInventory::create(['room_type_id' => $room->id, 'date' => '2026-10-11', 'units_total' => 2, 'units_booked' => 2]); // penuh
        StayInventory::create(['room_type_id' => $room->id, 'date' => '2026-10-12', 'units_total' => 2, 'units_booked' => 0]);

        try {
            $this->availability->reserve([[
                'bookable_type' => 'room', 'bookable_id' => $room->id,
                'checkin' => '2026-10-10', 'checkout' => '2026-10-13', 'qty' => 1,
            ]]);
            $this->fail('Seharusnya melempar AvailabilityException.');
        } catch (AvailabilityException) {
            // diharapkan
        }

        $this->assertSame(0, StayInventory::where('date', '2026-10-10')->value('units_booked'), 'Malam pertama tidak boleh ter-increment (rollback total).');
        $this->assertSame(2, StayInventory::where('date', '2026-10-11')->value('units_booked'));
        $this->assertSame(0, StayInventory::where('date', '2026-10-12')->value('units_booked'), 'Malam ketiga tidak boleh ter-increment (rollback total).');
    }

    /** TESTING-STRATEGY.md §4.2 #2: keranjang multi-item, satu item habis -> SELURUH booking gagal. */
    public function test_reserve_rolls_back_entire_multi_item_cart_when_any_item_is_insufficient(): void
    {
        $room = $this->makeRoom(['default_units' => 5]); // banyak stok
        $service = $this->makeService(['capacity' => 1]);

        ServiceCapacity::create([
            'service_id' => $service->id, 'date' => '2026-10-15', 'slot_start' => '09:00',
            'capacity_total' => 1, 'capacity_booked' => 1, // sudah penuh
        ]);

        try {
            $this->availability->reserve([
                ['bookable_type' => 'room', 'bookable_id' => $room->id, 'checkin' => '2026-10-15', 'checkout' => '2026-10-16', 'qty' => 1],
                ['bookable_type' => 'service', 'bookable_id' => $service->id, 'date' => '2026-10-15', 'time' => '09:00', 'qty' => 1],
            ]);
            $this->fail('Seharusnya melempar AvailabilityException.');
        } catch (AvailabilityException) {
            // diharapkan
        }

        // Item kamar (yang sebenarnya cukup stok) TIDAK boleh ikut ter-increment.
        $this->assertSame(0, StayInventory::where('room_type_id', $room->id)->where('date', '2026-10-15')->value('units_booked'));
    }

    /** TESTING-STRATEGY.md §4.2 #6: checkout tamu A = checkin tamu B (hari turnover) -> keduanya sukses. */
    public function test_back_to_back_stays_on_turnover_day_do_not_conflict(): void
    {
        $room = $this->makeRoom(['default_units' => 1]); // hanya 1 unit

        // Tamu A: 10-12. Tamu B: 12-14. Malam 12 TIDAK dipakai A (half-open).
        $this->availability->reserve([[
            'bookable_type' => 'room', 'bookable_id' => $room->id,
            'checkin' => '2026-10-10', 'checkout' => '2026-10-12', 'qty' => 1,
        ]]);

        // Tidak boleh melempar exception — tanggal 12 masih tersedia penuh untuk B.
        $this->availability->reserve([[
            'bookable_type' => 'room', 'bookable_id' => $room->id,
            'checkin' => '2026-10-12', 'checkout' => '2026-10-14', 'qty' => 1,
        ]]);

        $this->assertSame(1, StayInventory::where('date', '2026-10-10')->value('units_booked'));
        $this->assertSame(1, StayInventory::where('date', '2026-10-11')->value('units_booked'));
        // Malam turnover (12): TIDAK dipakai A (half-open), tapi checkin B —
        // harus persis 1 (dari B saja), BUKAN 0 (berarti B ditolak keliru)
        // atau 2 (berarti A ikut menghitung malam ini juga, dobel-pesan).
        $this->assertSame(1, StayInventory::where('date', '2026-10-12')->value('units_booked'));
        $this->assertSame(1, StayInventory::where('date', '2026-10-13')->value('units_booked'));
    }

    /** TESTING-STRATEGY.md §4.2 #7: blokir admin menimpa tanggal meski stok masih ada. */
    public function test_blocked_dates_are_rejected_even_when_stock_remains(): void
    {
        $room = $this->makeRoom(['default_units' => 5]);
        $admin = Admin::create(['name' => 'Owner', 'email' => 'owner-test@example.com', 'password' => 'x']);

        Block::create([
            'blockable_type' => 'room_type', 'blockable_id' => $room->id,
            'date_start' => '2026-10-20', 'date_end' => '2026-10-22',
            'reason' => 'Maintenance AC', 'created_by' => $admin->id,
        ]);

        $check = $this->availability->checkAvailability([[
            'bookable_type' => 'room', 'bookable_id' => $room->id,
            'checkin' => '2026-10-21', 'checkout' => '2026-10-23', 'qty' => 1,
        ]]);
        $this->assertFalse($check['available'], 'Blok admin harus membuat availability false meski units_total masih banyak.');

        $this->expectException(AvailabilityException::class);
        $this->availability->reserve([[
            'bookable_type' => 'room', 'bookable_id' => $room->id,
            'checkin' => '2026-10-21', 'checkout' => '2026-10-23', 'qty' => 1,
        ]]);
    }
}
