<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Service;
use App\Models\StayInventory;
use App\Services\Xendit\XenditGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeXenditGateway;
use Tests\TestCase;

/** API-CONTRACT.md §3 — POST /api/v1/bookings. */
class BookingCreationTest extends TestCase
{
    use RefreshDatabase;

    private FakeXenditGateway $xendit;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->xendit = new FakeXenditGateway();
        $this->app->instance(XenditGateway::class, $this->xendit);
    }

    private function makeRoom(array $overrides = []): Room
    {
        return Room::create(array_merge([
            'type' => 'room_'.uniqid(),
            'name_id' => 'Kamar Test', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-',
            'price_idr' => 500000, 'capacity' => 2, 'beds' => 1,
            'default_units' => 2, 'active' => true,
        ], $overrides));
    }

    private function makeService(array $overrides = []): Service
    {
        return Service::create(array_merge([
            'name_id' => 'Layanan Test', 'name_en' => 'Test Service',
            'desc_id' => '-', 'desc_en' => '-',
            'unit' => 'hour', 'price_idr' => 100000, 'capacity' => 3,
            'active' => true,
        ], $overrides));
    }

    private function validPayload(?array $itemsOverride = null): array
    {
        return [
            'guest' => [
                'name' => 'Jane Tan',
                'email' => 'jane@example.com',
                'phone' => '+65 8123 4567',
                'country' => 'SG',
            ],
            'note' => 'Late check-in',
            'display_currency' => 'SGD',
            'display_rate' => 0.088,
            'display_total' => 214.5,
            'items' => $itemsOverride,
        ];
    }

    public function test_creates_hold_booking_with_correct_totals_and_calls_xendit(): void
    {
        $room = $this->makeRoom(['price_idr' => 500000]);

        $payload = $this->validPayload([[
            'bookable_type' => 'room',
            'bookable_id' => $room->id,
            'checkin' => '2026-09-01',
            'checkout' => '2026-09-03', // 2 malam
            'qty' => 1,
        ]]);

        $response = $this->postJson('/api/v1/bookings', $payload);

        $response->assertCreated();
        $response->assertJsonPath('status', 'hold');
        // 2 malam x 500.000 = 1.000.000 subtotal, pajak 11% = 110.000, total 1.110.000
        $response->assertJsonPath('total_idr', 1_110_000);
        $this->assertNotEmpty($response->json('invoice_url'));

        $booking = Booking::where('code', $response->json('booking_code'))->firstOrFail();
        $this->assertSame('hold', $booking->status);
        $this->assertSame(1, $booking->items()->count());
        $this->assertSame(1, StayInventory::where('room_type_id', $room->id)->where('date', '2026-09-01')->value('units_booked'));

        $this->assertCount(1, $this->xendit->calls);
        $this->assertSame($booking->code, $this->xendit->calls[0]['external_id']);
        $this->assertSame(1_110_000, $this->xendit->calls[0]['amount_idr']);
        // BOOKING-FLOW.md §4.2 — success/failure_redirect_url dikirim ke Xendit
        // supaya tamu diarahkan balik ke halaman KOOKA (bukan diam di checkout
        // Xendit) setelah bayar/batal, lengkap dengan kode booking di query string.
        $this->assertSame(route('booking.success', ['code' => $booking->code]), $this->xendit->calls[0]['success_redirect_url']);
        $this->assertSame(route('booking.failed', ['code' => $booking->code]), $this->xendit->calls[0]['failure_redirect_url']);
    }

    public function test_returns_409_and_creates_no_booking_when_room_is_full(): void
    {
        $room = $this->makeRoom(['default_units' => 1]);
        StayInventory::create(['room_type_id' => $room->id, 'date' => '2026-09-10', 'units_total' => 1, 'units_booked' => 1]);

        $payload = $this->validPayload([[
            'bookable_type' => 'room',
            'bookable_id' => $room->id,
            'checkin' => '2026-09-10',
            'checkout' => '2026-09-11',
            'qty' => 1,
        ]]);

        $response = $this->postJson('/api/v1/bookings', $payload);

        $response->assertStatus(409);
        $response->assertJsonPath('error.code', 'AVAILABILITY_INSUFFICIENT');
        $this->assertSame(0, Booking::count());
        $this->assertEmpty($this->xendit->calls);
    }

    public function test_multi_item_cart_rolls_back_entirely_when_service_is_full(): void
    {
        $room = $this->makeRoom(['default_units' => 5]);
        $service = $this->makeService(['capacity' => 1]);
        \App\Models\ServiceCapacity::create([
            'service_id' => $service->id, 'date' => '2026-09-15', 'slot_start' => '09:00',
            'capacity_total' => 1, 'capacity_booked' => 1,
        ]);

        $payload = $this->validPayload([
            ['bookable_type' => 'room', 'bookable_id' => $room->id, 'checkin' => '2026-09-15', 'checkout' => '2026-09-16', 'qty' => 1],
            ['bookable_type' => 'service', 'bookable_id' => $service->id, 'date' => '2026-09-15', 'time' => '09:00', 'qty' => 1],
        ]);

        $response = $this->postJson('/api/v1/bookings', $payload);

        $response->assertStatus(409);
        $this->assertSame(0, Booking::count());
        // Item kamar yang sebenarnya cukup stok TIDAK boleh ikut ter-increment.
        $this->assertSame(0, StayInventory::where('room_type_id', $room->id)->where('date', '2026-09-15')->value('units_booked'));
    }

    public function test_validates_required_guest_fields(): void
    {
        $payload = $this->validPayload([['bookable_type' => 'room', 'bookable_id' => 1, 'checkin' => '2026-09-01', 'checkout' => '2026-09-02', 'qty' => 1]]);
        unset($payload['guest']['email']);

        $response = $this->postJson('/api/v1/bookings', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['guest.email']);
    }

    public function test_rejects_bookable_id_that_does_not_exist_in_catalog(): void
    {
        $payload = $this->validPayload([[
            'bookable_type' => 'room',
            'bookable_id' => 999999,
            'checkin' => '2026-09-01',
            'checkout' => '2026-09-02',
            'qty' => 1,
        ]]);

        $response = $this->postJson('/api/v1/bookings', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.bookable_id']);
    }
}
