<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\PriceOverride;
use App\Models\Room;
use App\Models\Service;
use App\Services\Xendit\XenditGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeXenditGateway;
use Tests\TestCase;

/**
 * IMPLEMENTATION-PLAN.md Tahap 8 / BOOKING-FLOW.md §9.2 — "Selesai bila...
 * breakdown per-malam benar untuk booking yang melintasi periode promo".
 * Tes ini menembus HTTP penuh (POST /api/v1/bookings) supaya membuktikan
 * BookingService::priceItems() BENAR-BENAR dipakai jalur nyata, bukan cuma
 * dites di level unit (lihat PricingResolverTest untuk itu).
 */
class DynamicPricingBookingTest extends TestCase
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

    private function validPayload(array $items): array
    {
        return [
            'guest' => ['name' => 'Jane Tan', 'email' => 'jane@example.com', 'phone' => '+65 8123 4567', 'country' => 'SG'],
            'note' => null,
            'display_currency' => null,
            'display_rate' => null,
            'display_total' => null,
            'items' => $items,
        ];
    }

    public function test_booking_crossing_promo_boundary_has_correct_per_night_subtotal_and_breakdown(): void
    {
        $room = $this->makeRoom(['price_idr' => 500000]);

        // Promo hanya berlaku 2026-09-05 (1 dari 3 malam menginap).
        PriceOverride::create([
            'bookable_type' => 'room', 'bookable_id' => $room->id,
            'label' => 'Promo Kemerdekaan', 'override_price_idr' => 350000,
            'date_start' => '2026-09-05', 'date_end' => '2026-09-05',
            'show_strikethrough' => true, 'priority' => 0, 'active' => true,
        ]);

        $payload = $this->validPayload([[
            'bookable_type' => 'room',
            'bookable_id' => $room->id,
            'checkin' => '2026-09-04',
            'checkout' => '2026-09-07', // malam: 09-04, 09-05 (promo), 09-06
            'qty' => 1,
        ]]);

        $response = $this->postJson('/api/v1/bookings', $payload);

        $response->assertCreated();
        // 500.000 + 350.000 + 500.000 = 1.350.000 subtotal
        $subtotal = 1_350_000;
        $tax = (int) round($subtotal * 0.11);
        $response->assertJsonPath('total_idr', $subtotal + $tax);

        $booking = Booking::where('code', $response->json('booking_code'))->with('items')->firstOrFail();
        $item = $booking->items->first();

        $this->assertSame($subtotal, $item->subtotal_idr);
        // price_idr = rata-rata per malam (1.350.000 / 3 = 450.000)
        $this->assertSame(450000, $item->price_idr);

        $breakdown = $item->schedule_json['nightly_breakdown'] ?? null;
        $this->assertNotNull($breakdown, 'nightly_breakdown harus ada karena harga bervariasi antar malam');
        $this->assertCount(3, $breakdown);
        $this->assertSame(['date' => '2026-09-04', 'price_idr' => 500000], $breakdown[0]);
        $this->assertSame(['date' => '2026-09-05', 'price_idr' => 350000], $breakdown[1]);
        $this->assertSame(['date' => '2026-09-06', 'price_idr' => 500000], $breakdown[2]);
    }

    public function test_booking_without_any_override_has_no_nightly_breakdown(): void
    {
        $room = $this->makeRoom(['price_idr' => 500000]);

        $payload = $this->validPayload([[
            'bookable_type' => 'room',
            'bookable_id' => $room->id,
            'checkin' => '2026-09-10',
            'checkout' => '2026-09-12',
            'qty' => 1,
        ]]);

        $response = $this->postJson('/api/v1/bookings', $payload);
        $response->assertCreated();

        $booking = Booking::where('code', $response->json('booking_code'))->with('items')->firstOrFail();
        $item = $booking->items->first();

        $this->assertSame(1_000_000, $item->subtotal_idr);
        $this->assertSame(500000, $item->price_idr);
        $this->assertArrayNotHasKey('nightly_breakdown', $item->schedule_json);
    }

    public function test_booking_fully_inside_promo_uses_override_for_every_night_without_breakdown(): void
    {
        $room = $this->makeRoom(['price_idr' => 500000]);

        PriceOverride::create([
            'bookable_type' => 'room', 'bookable_id' => $room->id,
            'label' => 'Promo Panjang', 'override_price_idr' => 400000,
            'date_start' => '2026-09-01', 'date_end' => '2026-09-30',
            'show_strikethrough' => true, 'priority' => 0, 'active' => true,
        ]);

        $payload = $this->validPayload([[
            'bookable_type' => 'room',
            'bookable_id' => $room->id,
            'checkin' => '2026-09-10',
            'checkout' => '2026-09-12',
            'qty' => 1,
        ]]);

        $response = $this->postJson('/api/v1/bookings', $payload);
        $response->assertCreated();

        $booking = Booking::where('code', $response->json('booking_code'))->with('items')->firstOrFail();
        $item = $booking->items->first();

        // Semua malam sama-sama 400.000 -> tidak ada variasi -> tidak perlu breakdown.
        $this->assertSame(800000, $item->subtotal_idr);
        $this->assertSame(400000, $item->price_idr);
        $this->assertArrayNotHasKey('nightly_breakdown', $item->schedule_json);
    }

    public function test_service_item_uses_override_price_for_its_specific_date(): void
    {
        $service = $this->makeService(['price_idr' => 100000]);

        PriceOverride::create([
            'bookable_type' => 'service', 'bookable_id' => $service->id,
            'label' => 'Diskon Tur', 'override_price_idr' => 75000,
            'date_start' => '2026-09-05', 'date_end' => '2026-09-05',
            'show_strikethrough' => true, 'priority' => 0, 'active' => true,
        ]);

        $payload = $this->validPayload([[
            'bookable_type' => 'service',
            'bookable_id' => $service->id,
            'date' => '2026-09-05',
            'time' => '09:00',
            'qty' => 2,
        ]]);

        $response = $this->postJson('/api/v1/bookings', $payload);
        $response->assertCreated();

        $booking = Booking::where('code', $response->json('booking_code'))->with('items')->firstOrFail();
        $item = $booking->items->first();

        $this->assertSame(75000, $item->price_idr);
        $this->assertSame(150000, $item->subtotal_idr); // 75.000 x qty 2
    }

    public function test_snapshot_price_is_not_affected_by_later_override_changes(): void
    {
        $room = $this->makeRoom(['price_idr' => 500000]);

        $override = PriceOverride::create([
            'bookable_type' => 'room', 'bookable_id' => $room->id,
            'label' => 'Promo Awal', 'override_price_idr' => 350000,
            'date_start' => null, 'date_end' => null,
            'show_strikethrough' => true, 'priority' => 0, 'active' => true,
        ]);

        $payload = $this->validPayload([[
            'bookable_type' => 'room',
            'bookable_id' => $room->id,
            'checkin' => '2026-09-20',
            'checkout' => '2026-09-21',
            'qty' => 1,
        ]]);

        $response = $this->postJson('/api/v1/bookings', $payload);
        $response->assertCreated();

        $booking = Booking::where('code', $response->json('booking_code'))->with('items')->firstOrFail();
        $originalSubtotal = $booking->items->first()->subtotal_idr;
        $this->assertSame(350000, $originalSubtotal);

        // ERD.md §11 prinsip #1: admin ubah/nonaktifkan override SETELAH
        // booking dibuat -> booking yang sudah ada TIDAK ikut berubah.
        $override->update(['active' => false]);

        $booking->refresh();
        $this->assertSame($originalSubtotal, $booking->items->first()->subtotal_idr);
    }
}
