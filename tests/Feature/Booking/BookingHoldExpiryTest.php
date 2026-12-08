<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\Room;
use App\Models\StayInventory;
use App\Services\BookingService;
use App\Services\Xendit\XenditGateway;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeXenditGateway;
use Tests\TestCase;

/**
 * AVAILABILITY.md §6 / TESTING-STRATEGY.md §4.2 #4 — job `bookings:expire-
 * holds`. Pakai Carbon::setTestNow() untuk lompat waktu, BUKAN sleep()
 * sungguhan (TESTING-STRATEGY.md §1).
 */
class BookingHoldExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->app->instance(XenditGateway::class, new FakeXenditGateway());
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_command_expires_due_holds_and_releases_stock(): void
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar', 'name_en' => 'Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 1, 'active' => true,
        ]);

        $result = app(BookingService::class)->createBooking(
            guest: ['name' => 'Jane Tan', 'email' => 'jane@example.com', 'phone' => '+65 8123 4567', 'country' => 'SG'],
            items: [['bookable_type' => 'room', 'bookable_id' => $room->id, 'checkin' => '2026-11-01', 'checkout' => '2026-11-02', 'qty' => 1]],
            note: null,
            displayCurrency: null,
            displayRate: null,
            displayTotal: null,
        );

        $booking = $result['booking'];
        $this->assertSame(1, StayInventory::where('room_type_id', $room->id)->where('date', '2026-11-01')->value('units_booked'));

        // Lompat waktu melewati batas hold (30 menit).
        CarbonImmutable::setTestNow(CarbonImmutable::parse($booking->invoice_expires_at)->addMinute());

        $this->artisan('bookings:expire-holds')->assertSuccessful();

        $booking->refresh();
        $this->assertSame('expired', $booking->status);
        $this->assertSame(0, StayInventory::where('room_type_id', $room->id)->where('date', '2026-11-01')->value('units_booked'));
    }

    public function test_command_does_not_touch_holds_that_are_not_yet_due(): void
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar', 'name_en' => 'Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 1, 'active' => true,
        ]);

        $result = app(BookingService::class)->createBooking(
            guest: ['name' => 'Jane Tan', 'email' => 'jane@example.com', 'phone' => '+65 8123 4567', 'country' => 'SG'],
            items: [['bookable_type' => 'room', 'bookable_id' => $room->id, 'checkin' => '2026-11-05', 'checkout' => '2026-11-06', 'qty' => 1]],
            note: null,
            displayCurrency: null,
            displayRate: null,
            displayTotal: null,
        );

        $this->artisan('bookings:expire-holds')->assertSuccessful();

        $result['booking']->refresh();
        $this->assertSame('hold', $result['booking']->status, 'Booking yang belum lewat invoice_expires_at tidak boleh ikut di-expire.');
    }

    public function test_already_paid_booking_is_never_expired_even_if_expires_at_has_passed(): void
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar', 'name_en' => 'Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 1, 'active' => true,
        ]);

        $booking = Booking::create([
            'code' => 'KOOKA-261101-PAID1',
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'paid', 'paid_at' => now(), 'subtotal_idr' => 500000, 'tax_idr' => 55000, 'total_idr' => 555000,
            'invoice_expires_at' => now()->subMinutes(60), // sudah lama lewat, tapi statusnya paid
        ]);

        $this->artisan('bookings:expire-holds')->assertSuccessful();

        $booking->refresh();
        $this->assertSame('paid', $booking->status);
    }
}
