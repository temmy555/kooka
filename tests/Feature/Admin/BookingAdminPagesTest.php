<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// route:list membuktikan route TERDAFTAR, bukan bahwa halamannya benar-benar
// render tanpa error — sama seperti AvailabilityAdminPagesTest (Tahap 4).
// Smoke test untuk BookingResource baru Tahap 5.
class BookingAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-booking-admin-test@example.com', 'password' => 'x',
        ]);
        $this->owner->assignRole('Owner');
    }

    public function test_bookings_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')
            ->get('/admin/bookings')
            ->assertOk();
    }

    public function test_booking_view_page_renders_with_items(): void
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar', 'name_en' => 'Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => true,
        ]);

        $booking = Booking::create([
            'code' => 'KOOKA-261201-ADMIN',
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'paid', 'paid_at' => now(),
            'subtotal_idr' => 1000000, 'tax_idr' => 110000, 'total_idr' => 1110000,
        ]);

        BookingItem::create([
            'booking_id' => $booking->id,
            'bookable_type' => 'room',
            'bookable_id' => $room->id,
            'unit' => 'night',
            'qty' => 1,
            'price_idr' => 500000,
            'subtotal_idr' => 1000000,
            'schedule_json' => ['checkin' => '2026-12-01', 'checkout' => '2026-12-03'],
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/bookings/{$booking->id}")
            ->assertOk()
            ->assertSee('KOOKA-261201-ADMIN');
    }
}
