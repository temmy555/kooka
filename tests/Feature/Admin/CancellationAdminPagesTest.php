<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Refund;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Smoke test untuk CancellationRequestResource + RefundResource baru Tahap 7
// (pola sama seperti BookingAdminPagesTest/AvailabilityAdminPagesTest).
class CancellationAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-cancellation-admin-test@example.com', 'password' => 'x',
        ]);
        $this->owner->assignRole('Owner');
    }

    private function makeBooking(): Booking
    {
        return Booking::create([
            'code' => 'KOOKA-260901-ADMIN',
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'paid', 'subtotal_idr' => 1_000_000, 'tax_idr' => 110_000, 'total_idr' => 1_110_000,
        ]);
    }

    public function test_cancellation_requests_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')
            ->get('/admin/cancellation-requests')
            ->assertOk();
    }

    public function test_cancellation_request_view_page_renders(): void
    {
        $booking = $this->makeBooking();
        $request = CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'Rencana berubah',
            'requested_at' => now(), 'status' => 'pending',
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/cancellation-requests/{$request->id}")
            ->assertOk()
            ->assertSee('KOOKA-260901-ADMIN')
            ->assertSee('Rencana berubah');
    }

    public function test_refunds_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')
            ->get('/admin/refunds')
            ->assertOk();
    }

    public function test_refund_view_page_renders(): void
    {
        $booking = $this->makeBooking();
        $request = CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'x',
            'requested_at' => now(), 'status' => 'approved', 'resolved_at' => now(),
        ]);
        $refund = Refund::create([
            'booking_id' => $booking->id, 'cancellation_request_id' => $request->id,
            'amount_idr' => 1_110_000, 'method' => 'manual_transfer', 'status' => 'pending',
            'initiated_by' => $this->owner->id, 'initiated_at' => now(),
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/refunds/{$refund->id}")
            ->assertOk()
            ->assertSee('KOOKA-260901-ADMIN');
    }
}
