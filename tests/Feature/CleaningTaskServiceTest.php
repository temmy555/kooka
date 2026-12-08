<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\CleaningTask;
use App\Models\Room;
use App\Models\Service;
use App\Services\CleaningTaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ERD.md §7 — CleaningTaskService::createForCheckout() adalah SATU-SATUNYA
 * jalur pembuatan tugas cleaning `trigger_source = checkout`. Tes ini murni
 * level Service, TANPA lewat HTTP/BookingService (lihat
 * tests/Feature/Booking/BookingCheckInOutTest.php untuk alur penuh via
 * BookingService::markCheckedOut()).
 */
class CleaningTaskServiceTest extends TestCase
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

    private function makeAdmin(): Admin
    {
        return Admin::create(['name' => 'Owner Test', 'email' => 'owner+'.uniqid().'@kooka.test', 'password' => 'secret']);
    }

    private function makeBookingWithRoomItem(Room $room, array $itemOverrides = []): Booking
    {
        $booking = Booking::create([
            'code' => 'KOOKA-260901-'.strtoupper(substr(uniqid(), -5)),
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'checked_in', 'subtotal_idr' => 1_000_000, 'tax_idr' => 110_000, 'total_idr' => 1_110_000,
        ]);

        $booking->items()->create(array_merge([
            'bookable_type' => 'room', 'bookable_id' => $room->id, 'unit' => 'night',
            'qty' => 1, 'price_idr' => 500000, 'subtotal_idr' => 1_000_000,
            'schedule_json' => ['checkin' => '2026-09-01', 'checkout' => '2026-09-03'],
        ], $itemOverrides));

        return $booking->fresh('items');
    }

    public function test_creates_one_cleaning_task_per_room_item(): void
    {
        $room = $this->makeRoom();
        $booking = $this->makeBookingWithRoomItem($room);

        app(CleaningTaskService::class)->createForCheckout($booking);

        $this->assertSame(1, CleaningTask::count());
        $task = CleaningTask::first();
        $this->assertSame($room->id, $task->room_type_id);
        $this->assertSame($booking->items->first()->id, $task->booking_item_id);
        $this->assertSame('checkout', $task->trigger_source);
        $this->assertSame('pending', $task->status);
        $this->assertSame('2026-09-03', $task->due_date->toDateString());
    }

    public function test_ignores_service_items(): void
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

        app(CleaningTaskService::class)->createForCheckout($booking->fresh('items'));

        $this->assertSame(0, CleaningTask::count());
    }

    public function test_is_idempotent_when_called_twice_for_the_same_booking_item(): void
    {
        $room = $this->makeRoom();
        $booking = $this->makeBookingWithRoomItem($room);

        $service = app(CleaningTaskService::class);
        $service->createForCheckout($booking);
        $service->createForCheckout($booking);

        $this->assertSame(1, CleaningTask::count());
    }

    public function test_mark_done_records_completed_by_and_at_and_optional_notes(): void
    {
        $room = $this->makeRoom();
        $booking = $this->makeBookingWithRoomItem($room);
        app(CleaningTaskService::class)->createForCheckout($booking);
        $task = CleaningTask::first();
        $admin = $this->makeAdmin();

        $updated = app(CleaningTaskService::class)->markDone($task, $admin, 'Sudah dibersihkan, sprei diganti.');

        $this->assertSame('done', $updated->status);
        $this->assertSame($admin->id, $updated->completed_by);
        $this->assertNotNull($updated->completed_at);
        $this->assertSame('Sudah dibersihkan, sprei diganti.', $updated->notes);
    }

    public function test_mark_done_keeps_existing_notes_when_none_given(): void
    {
        $task = CleaningTask::create([
            'room_type_id' => $this->makeRoom()->id,
            'trigger_source' => 'manual',
            'due_date' => '2026-09-05',
            'status' => 'pending',
            'notes' => 'Deep clean mingguan',
        ]);
        $admin = $this->makeAdmin();

        $updated = app(CleaningTaskService::class)->markDone($task, $admin);

        $this->assertSame('Deep clean mingguan', $updated->notes);
    }
}
