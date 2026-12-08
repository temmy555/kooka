<?php

namespace Tests\Feature\Booking;

use App\Exceptions\InvalidBookingStatusException;
use App\Models\Booking;
use App\Models\CleaningTask;
use App\Models\Room;
use App\Models\Service;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * IMPLEMENTATION-PLAN.md Tahap 9 / ADMIN-PANEL.md §3.1 — "Tandai Check-in"/
 * "Tandai Check-out", termasuk auto-trigger cleaning_tasks saat checkout
 * (ERD.md §7, BOOKING-FLOW.md state machine hold->paid/confirmed->
 * checked_in->checked_out).
 */
class BookingCheckInOutTest extends TestCase
{
    use RefreshDatabase;

    private function makeRoom(): Room
    {
        return Room::create([
            'type' => 'room_'.uniqid(),
            'name_id' => 'Kamar Test', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-',
            'price_idr' => 500000, 'capacity' => 2, 'beds' => 1,
            'default_units' => 2, 'active' => true,
        ]);
    }

    private function makeBooking(string $status, Room $room): Booking
    {
        $booking = Booking::create([
            'code' => 'KOOKA-260901-'.strtoupper(substr(uniqid(), -5)),
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => $status, 'subtotal_idr' => 1_000_000, 'tax_idr' => 110_000, 'total_idr' => 1_110_000,
        ]);
        $booking->items()->create([
            'bookable_type' => 'room', 'bookable_id' => $room->id, 'unit' => 'night',
            'qty' => 1, 'price_idr' => 500000, 'subtotal_idr' => 1_000_000,
            'schedule_json' => ['checkin' => '2026-09-01', 'checkout' => '2026-09-03'],
        ]);

        return $booking->fresh('items');
    }

    public function test_marks_paid_booking_as_checked_in(): void
    {
        $booking = $this->makeBooking('paid', $this->makeRoom());

        app(BookingService::class)->markCheckedIn($booking);

        $this->assertSame('checked_in', $booking->fresh()->status);
    }

    public function test_marks_confirmed_booking_as_checked_in(): void
    {
        $booking = $this->makeBooking('confirmed', $this->makeRoom());

        app(BookingService::class)->markCheckedIn($booking);

        $this->assertSame('checked_in', $booking->fresh()->status);
    }

    public function test_cannot_check_in_a_hold_booking(): void
    {
        $booking = $this->makeBooking('hold', $this->makeRoom());

        $this->expectException(InvalidBookingStatusException::class);
        app(BookingService::class)->markCheckedIn($booking);
    }

    public function test_checking_out_updates_status_and_creates_cleaning_task_per_room_item(): void
    {
        $room = $this->makeRoom();
        $booking = $this->makeBooking('checked_in', $room);

        app(BookingService::class)->markCheckedOut($booking);

        $fresh = $booking->fresh();
        $this->assertSame('checked_out', $fresh->status);

        $this->assertSame(1, CleaningTask::count());
        $task = CleaningTask::first();
        $this->assertSame($room->id, $task->room_type_id);
        $this->assertSame('checkout', $task->trigger_source);
        $this->assertSame('2026-09-03', $task->due_date->toDateString());
        $this->assertSame($fresh->items->first()->id, $task->booking_item_id);
    }

    public function test_cannot_check_out_a_booking_that_never_checked_in(): void
    {
        $booking = $this->makeBooking('paid', $this->makeRoom());

        $this->expectException(InvalidBookingStatusException::class);
        app(BookingService::class)->markCheckedOut($booking);

        $this->assertSame(0, CleaningTask::count());
    }

    public function test_checkout_ignores_service_only_bookings_no_cleaning_task_created(): void
    {
        $service = Service::create([
            'name_id' => 'Tur Test', 'name_en' => 'Test Tour', 'desc_id' => '-', 'desc_en' => '-',
            'unit' => 'hour', 'price_idr' => 100000, 'capacity' => 3, 'active' => true,
        ]);
        $booking = Booking::create([
            'code' => 'KOOKA-260901-'.strtoupper(substr(uniqid(), -5)),
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'checked_in', 'subtotal_idr' => 200000, 'tax_idr' => 22000, 'total_idr' => 222000,
        ]);
        $booking->items()->create([
            'bookable_type' => 'service', 'bookable_id' => $service->id, 'unit' => 'hour',
            'qty' => 2, 'price_idr' => 100000, 'subtotal_idr' => 200000,
            'schedule_json' => ['date' => '2026-09-01', 'time' => '09:00'],
        ]);

        app(BookingService::class)->markCheckedOut($booking->fresh('items'));

        $this->assertSame('checked_out', $booking->fresh()->status);
        $this->assertSame(0, CleaningTask::count());
    }
}
