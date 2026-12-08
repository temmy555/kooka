<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\CleaningTask;
use App\Models\InventoryItem;
use App\Models\Refund;
use App\Models\Room;
use App\Models\StayInventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * ADMIN-PANEL.md §4 — dashboard widgets, disesuaikan per role. Menguji DUA
 * hal: (1) halaman dashboard render OK untuk tiap role dengan widget yang
 * SEHARUSNYA terlihat/tidak terlihat sesuai matrix §4, (2) angka yang
 * dihitung widget benar (bukan cuma "tidak error").
 */
class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Owner', 'Front Desk', 'Finance', 'Cleaning Staff'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'admin']);
        }
    }

    private function makeAdmin(string $role): Admin
    {
        $admin = Admin::create([
            'name' => "{$role} Test", 'email' => strtolower(str_replace(' ', '-', $role)).'-dash-test@example.com', 'password' => 'x',
        ]);
        $admin->assignRole($role);

        return $admin;
    }

    public function test_owner_sees_all_stat_widgets(): void
    {
        $owner = $this->makeAdmin('Owner');

        $response = $this->actingAs($owner, 'admin')->get('/admin');

        $response->assertOk();
        $response->assertSee('Permintaan Pembatalan Tertunda');
        $response->assertSee('Tugas Cleaning Pending');
        $response->assertSee('Invoice Xendit Pending');
        $response->assertSee('Refund Manual Pending');
        $response->assertSee('Stok Menipis');
        $response->assertSee('Perlu Check-in Hari Ini');
        $response->assertSee('Perlu Check-out Hari Ini');
        $response->assertSee('Persiapan Check-in — 3 Hari ke Depan');
        // Pendapatan Bulan Ini & Okupansi Hari Ini sementara disembunyikan
        // (5 Jul 2026, permintaan user) — lihat OperationsStatsWidget::getStats().
        $response->assertDontSee('Pendapatan Bulan Ini');
        $response->assertDontSee('Okupansi Hari Ini');
    }

    public function test_front_desk_sees_only_its_relevant_widgets(): void
    {
        $frontDesk = $this->makeAdmin('Front Desk');

        $response = $this->actingAs($frontDesk, 'admin')->get('/admin');

        $response->assertOk();
        $response->assertSee('Tugas Cleaning Pending');
        $response->assertSee('Perlu Check-in Hari Ini');
        $response->assertSee('Persiapan Check-in — 3 Hari ke Depan');
        $response->assertDontSee('Permintaan Pembatalan Tertunda');
        $response->assertDontSee('Invoice Xendit Pending');
        $response->assertDontSee('Refund Manual Pending');
        $response->assertDontSee('Stok Menipis');
        // Pendapatan Bulan Ini & Okupansi Hari Ini sementara disembunyikan untuk semua role.
        $response->assertDontSee('Pendapatan Bulan Ini');
        $response->assertDontSee('Okupansi Hari Ini');
    }

    public function test_finance_sees_only_its_relevant_widgets(): void
    {
        $finance = $this->makeAdmin('Finance');

        $response = $this->actingAs($finance, 'admin')->get('/admin');

        $response->assertOk();
        $response->assertSee('Refund Manual Pending');
        $response->assertSee('Stok Menipis');
        $response->assertDontSee('Permintaan Pembatalan Tertunda');
        $response->assertDontSee('Tugas Cleaning Pending');
        $response->assertDontSee('Okupansi Hari Ini');
        $response->assertDontSee('Invoice Xendit Pending');
        $response->assertDontSee('Perlu Check-in Hari Ini');
        $response->assertDontSee('Persiapan Check-in — 3 Hari ke Depan');
        // Pendapatan Bulan Ini sementara disembunyikan untuk semua role.
        $response->assertDontSee('Pendapatan Bulan Ini');
    }

    public function test_cleaning_staff_sees_only_cleaning_widget(): void
    {
        $cleaningStaff = $this->makeAdmin('Cleaning Staff');

        $response = $this->actingAs($cleaningStaff, 'admin')->get('/admin');

        $response->assertOk();
        $response->assertSee('Tugas Cleaning Pending');
        $response->assertDontSee('Permintaan Pembatalan Tertunda');
        $response->assertDontSee('Pendapatan Bulan Ini');
        $response->assertDontSee('Okupansi Hari Ini');
        $response->assertDontSee('Perlu Check-in Hari Ini');
        $response->assertDontSee('Persiapan Check-in — 3 Hari ke Depan');
    }

    public function test_stat_values_are_computed_correctly(): void
    {
        $owner = $this->makeAdmin('Owner');

        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 4, 'active' => true,
        ]);
        StayInventory::create(['room_type_id' => $room->id, 'date' => Carbon::today()->toDateString(), 'units_total' => 4, 'units_booked' => 1]);

        $booking = Booking::create([
            'code' => 'KOOKA-DASH-'.strtoupper(substr(uniqid(), -5)),
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+62 812',
            'status' => 'checked_out', 'subtotal_idr' => 900000, 'tax_idr' => 99000, 'total_idr' => 999000,
            'paid_at' => Carbon::now(),
        ]);
        CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'Uji', 'requested_at' => Carbon::now(), 'status' => 'pending',
        ]);
        CleaningTask::create([
            'room_type_id' => $room->id, 'trigger_source' => 'manual', 'due_date' => Carbon::today()->toDateString(), 'status' => 'pending',
        ]);
        Refund::create([
            'booking_id' => $booking->id, 'amount_idr' => 500000, 'method' => 'manual_transfer', 'status' => 'pending',
            'initiated_by' => $owner->id,
        ]);
        InventoryItem::create([
            'name' => 'Sabun Uji', 'unit' => 'pcs', 'current_stock' => 2, 'min_threshold' => 5, 'active' => true,
        ]);

        $response = $this->actingAs($owner, 'admin')->get('/admin');

        $response->assertOk();
        // 1 dari masing-masing kategori uji.
        $response->assertSeeInOrder(['Permintaan Pembatalan Tertunda', '1']);
        $response->assertSeeInOrder(['Tugas Cleaning Pending', '1']);
        $response->assertSeeInOrder(['Refund Manual Pending', '1']);
        $response->assertSeeInOrder(['Stok Menipis', '1']);
        // Pendapatan Bulan Ini & Okupansi Hari Ini sementara disembunyikan
        // (5 Jul 2026, permintaan user) — lihat OperationsStatsWidget::getStats().
        $response->assertDontSee('Rp 999.000');
        $response->assertDontSee('25%');
    }

    private function makeRoom(): Room
    {
        return Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 4, 'active' => true,
        ]);
    }

    private function makeBookingWithCheckin(Room $room, string $checkin, string $guestName): Booking
    {
        $booking = Booking::create([
            'code' => 'KOOKA-DASH-'.strtoupper(substr(uniqid(), -5)),
            'guest_name' => $guestName, 'guest_email' => strtolower(str_replace(' ', '.', $guestName)).'@example.com',
            'guest_phone' => '+62 812-0000',
            'status' => 'paid', 'subtotal_idr' => 500000, 'tax_idr' => 55000, 'total_idr' => 555000,
        ]);
        $booking->items()->create([
            'bookable_type' => 'room', 'bookable_id' => $room->id, 'unit' => 'night',
            'qty' => 1, 'price_idr' => 500000, 'subtotal_idr' => 500000,
            'schedule_json' => ['checkin' => $checkin, 'checkout' => Carbon::parse($checkin)->addDay()->toDateString()],
        ]);

        return $booking;
    }

    public function test_upcoming_checkins_shows_only_h1_to_h3_window(): void
    {
        $owner = $this->makeAdmin('Owner');
        $room = $this->makeRoom();
        $today = Carbon::today();

        $this->makeBookingWithCheckin($room, $today->copy()->toDateString(), 'Tamu Hari Ini'); // sudah di daftar lain
        $this->makeBookingWithCheckin($room, $today->copy()->addDay()->toDateString(), 'Tamu Besok'); // H+1
        $this->makeBookingWithCheckin($room, $today->copy()->addDays(3)->toDateString(), 'Tamu Tiga Hari'); // H+3
        $this->makeBookingWithCheckin($room, $today->copy()->addDays(4)->toDateString(), 'Tamu Empat Hari'); // di luar jendela

        $response = $this->actingAs($owner, 'admin')->get('/admin');

        $response->assertOk();
        $response->assertSee('Tamu Besok');
        $response->assertSee('Tamu Tiga Hari');
        $response->assertDontSee('Tamu Empat Hari');
        // "Tamu Hari Ini" TIDAK boleh muncul di daftar 3-hari (sudah ada di "Perlu Check-in Hari Ini").
        $response->assertSeeInOrder(['Perlu Check-in Hari Ini', 'Tamu Hari Ini', 'Persiapan Check-in — 3 Hari ke Depan', 'Tamu Besok']);
    }

    public function test_upcoming_checkins_ignores_non_paid_confirmed_bookings(): void
    {
        $owner = $this->makeAdmin('Owner');
        $room = $this->makeRoom();
        $booking = $this->makeBookingWithCheckin($room, Carbon::today()->addDays(2)->toDateString(), 'Tamu Hold');
        $booking->update(['status' => 'hold']);

        $response = $this->actingAs($owner, 'admin')->get('/admin');

        $response->assertOk();
        $response->assertDontSee('Tamu Hold');
    }
}
