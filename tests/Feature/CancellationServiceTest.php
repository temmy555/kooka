<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Room;
use App\Models\StayInventory;
use App\Notifications\CancellationApproved;
use App\Notifications\CancellationRejected;
use App\Services\CancellationService;
use App\Services\Xendit\XenditGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeXenditGateway;
use Tests\TestCase;

/**
 * BOOKING-FLOW.md §10 / ADMIN-PANEL.md §3.2-3.3 — approve/reject +
 * eksekusi refund. Selalu lewat FakeXenditGateway (TESTING-STRATEGY.md §2),
 * tidak pernah keluar jaringan sungguhan.
 */
class CancellationServiceTest extends TestCase
{
    use RefreshDatabase;

    private FakeXenditGateway $xendit;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->xendit = new FakeXenditGateway;
        $this->app->instance(XenditGateway::class, $this->xendit);
    }

    private function makeBookingWithRoom(array $overrides = []): Booking
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => true,
        ]);
        StayInventory::create(['room_type_id' => $room->id, 'date' => '2026-09-01', 'units_total' => 2, 'units_booked' => 1]);
        StayInventory::create(['room_type_id' => $room->id, 'date' => '2026-09-02', 'units_total' => 2, 'units_booked' => 1]);

        $booking = Booking::create(array_merge([
            'code' => 'KOOKA-260901-ABCDE',
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'paid', 'subtotal_idr' => 1_000_000, 'tax_idr' => 110_000, 'total_idr' => 1_110_000,
            'xendit_invoice_id' => 'fake-invoice-KOOKA-260901-ABCDE',
        ], $overrides));

        $booking->items()->create([
            'bookable_type' => 'room', 'bookable_id' => $room->id, 'unit' => 'night',
            'qty' => 1, 'price_idr' => 500000, 'subtotal_idr' => 1_000_000,
            'schedule_json' => ['checkin' => '2026-09-01', 'checkout' => '2026-09-03'],
        ]);

        return $booking->fresh('items');
    }

    private function makeAdmin(): Admin
    {
        return Admin::create(['name' => 'Owner Test', 'email' => 'owner+'.uniqid().'@kooka.test', 'password' => 'secret']);
    }

    public function test_approve_card_payment_creates_completed_auto_card_refund_and_marks_booking_refunded(): void
    {
        $booking = $this->makeBookingWithRoom(['payment_method' => 'CREDIT_CARD']);
        $request = CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'Berubah rencana',
            'requested_at' => now(), 'status' => 'pending',
        ]);
        $admin = $this->makeAdmin();

        $refund = app(CancellationService::class)->approve($request, $admin, 'Disetujui, kartu.');

        $this->assertSame('auto_card', $refund->method);
        $this->assertSame('completed', $refund->status);
        $this->assertSame('fake-refund-fake-invoice-KOOKA-260901-ABCDE', $refund->xendit_refund_id);
        $this->assertSame(1_110_000, $refund->amount_idr);
        // Refund langsung SUCCEEDED (default FakeXenditGateway) -> booking
        // ikut lanjut ke 'refunded', bukan berhenti di 'cancelled' saja.
        $this->assertSame('refunded', $booking->fresh()->status);
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertCount(1, $this->xendit->refundCalls);
        $this->assertSame('CANCELLATION', $this->xendit->refundCalls[0]['reason']);

        // Inventaris dilepas (units_booked 1 -> 0 utk kedua tanggal malam).
        $this->assertSame(0, StayInventory::where('date', '2026-09-01')->value('units_booked'));
        $this->assertSame(0, StayInventory::where('date', '2026-09-02')->value('units_booked'));

        Notification::assertSentOnDemand(CancellationApproved::class);
    }

    public function test_approve_card_payment_when_refund_not_immediately_succeeded_stays_processing_and_booking_stays_cancelled(): void
    {
        $this->xendit->refundStatus = 'PENDING';

        $booking = $this->makeBookingWithRoom(['payment_method' => 'CREDIT_CARD']);
        $request = CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'Berubah rencana',
            'requested_at' => now(), 'status' => 'pending',
        ]);

        $refund = app(CancellationService::class)->approve($request, $this->makeAdmin());

        $this->assertSame('processing', $refund->status);
        // Booking SUDAH cancelled (approval selalu terjadi), tapi BELUM
        // refunded sampai refund benar-benar completed (BOOKING-FLOW.md §10.2).
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_approve_card_payment_when_xendit_call_throws_marks_refund_failed_but_keeps_cancellation(): void
    {
        $this->xendit->refundShouldFail = true;

        $booking = $this->makeBookingWithRoom(['payment_method' => 'CREDIT_CARD']);
        $request = CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'Berubah rencana',
            'requested_at' => now(), 'status' => 'pending',
        ]);

        $refund = app(CancellationService::class)->approve($request, $this->makeAdmin());

        $this->assertSame('failed', $refund->status);
        $this->assertNotNull($refund->note);
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_approve_non_card_payment_creates_pending_manual_transfer_refund(): void
    {
        $booking = $this->makeBookingWithRoom(['payment_method' => 'BANK_TRANSFER']);
        $request = CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'Berubah rencana',
            'requested_at' => now(), 'status' => 'pending',
        ]);

        $refund = app(CancellationService::class)->approve($request, $this->makeAdmin());

        $this->assertSame('manual_transfer', $refund->method);
        $this->assertSame('pending', $refund->status);
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertEmpty($this->xendit->refundCalls);
    }

    public function test_reject_leaves_booking_status_untouched_and_notifies_guest(): void
    {
        $booking = $this->makeBookingWithRoom(['status' => 'paid']);
        $request = CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'Berubah rencana',
            'requested_at' => now(), 'status' => 'pending',
        ]);

        app(CancellationService::class)->reject($request, $this->makeAdmin(), 'Sudah lewat masa tenggang.');

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertSame('paid', $booking->fresh()->status);
        Notification::assertSentOnDemand(CancellationRejected::class);
    }

    public function test_approving_already_resolved_request_throws(): void
    {
        $booking = $this->makeBookingWithRoom();
        $request = CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'x',
            'requested_at' => now(), 'status' => 'approved', 'resolved_at' => now(),
        ]);

        $this->expectException(\App\Exceptions\CancellationRequestException::class);
        app(CancellationService::class)->approve($request, $this->makeAdmin());
    }

    public function test_mark_manual_transfer_completed_sets_booking_refunded(): void
    {
        $booking = $this->makeBookingWithRoom(['payment_method' => 'QRIS', 'status' => 'cancelled']);
        $request = CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'x',
            'requested_at' => now(), 'status' => 'approved', 'resolved_at' => now(),
        ]);
        $refund = \App\Models\Refund::create([
            'booking_id' => $booking->id, 'cancellation_request_id' => $request->id,
            'amount_idr' => $booking->total_idr, 'method' => 'manual_transfer', 'status' => 'pending',
            'initiated_by' => $this->makeAdmin()->id, 'initiated_at' => now(),
        ]);

        app(CancellationService::class)->markManualTransferCompleted($refund, 'refunds/proof/bukti.jpg');

        $refund->refresh();
        $this->assertSame('completed', $refund->status);
        $this->assertSame('refunds/proof/bukti.jpg', $refund->proof_file);
        $this->assertNotNull($refund->completed_at);
        $this->assertSame('refunded', $booking->fresh()->status);
    }
}
