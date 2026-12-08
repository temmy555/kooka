<?php

namespace Tests\Feature\Availability;

use App\Models\Room;
use App\Models\StayInventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API-CONTRACT.md §2 — POST /api/v1/availability/check. */
class AvailabilityCheckEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_available_true_for_room_with_stock(): void
    {
        $room = Room::create([
            'type' => 'api_test_room', 'name_id' => 'Kamar', 'name_en' => 'Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 100000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 3, 'active' => true,
        ]);

        $response = $this->postJson('/api/v1/availability/check', [
            'items' => [[
                'bookable_type' => 'room',
                'bookable_id' => $room->id,
                'checkin' => '2026-11-01',
                'checkout' => '2026-11-03',
                'qty' => 1,
            ]],
        ]);

        $response->assertOk()->assertJson([
            'available' => true,
            'items' => [
                ['bookable_type' => 'room', 'bookable_id' => $room->id, 'available' => true, 'remaining' => 3],
            ],
        ]);
    }

    public function test_returns_available_false_when_room_is_fully_booked(): void
    {
        $room = Room::create([
            'type' => 'api_test_room_full', 'name_id' => 'Kamar Penuh', 'name_en' => 'Full Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 100000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 1, 'active' => true,
        ]);
        StayInventory::create(['room_type_id' => $room->id, 'date' => '2026-11-05', 'units_total' => 1, 'units_booked' => 1]);

        $response = $this->postJson('/api/v1/availability/check', [
            'items' => [[
                'bookable_type' => 'room',
                'bookable_id' => $room->id,
                'checkin' => '2026-11-05',
                'checkout' => '2026-11-06',
                'qty' => 1,
            ]],
        ]);

        $response->assertOk()->assertJson([
            'available' => false,
            'items' => [
                ['bookable_type' => 'room', 'bookable_id' => $room->id, 'available' => false, 'remaining' => 0],
            ],
        ]);
    }

    public function test_validates_required_fields(): void
    {
        $response = $this->postJson('/api/v1/availability/check', ['items' => []]);

        $response->assertStatus(422);
    }

    public function test_rejects_room_item_missing_checkin_checkout(): void
    {
        $response = $this->postJson('/api/v1/availability/check', [
            'items' => [['bookable_type' => 'room', 'bookable_id' => 1]],
        ]);

        $response->assertStatus(422);
    }
}
