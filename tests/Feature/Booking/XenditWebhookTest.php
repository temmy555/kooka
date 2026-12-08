<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\Room;
use App\Models\StayInventory;
use App\Models\XenditEvent;
use App\Notifications\BookingConfirmed;
use App\Services\Xendit\XenditGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeXenditGateway;
use Tests\TestCase;

/**
 * BOOKING-FLOW.md §4.3 / TESTING-STRATEGY.md §5.2 — idempotensi webhook
 * Xendit. Tidak pernah menyentuh Xendit sungguhan (fixture payload statis,
 * lihat §5.3), FakeXenditGateway dibind supaya BookingService::createBooking
 * (dipakai untuk menyiapkan data test) juga tidak keluar jaringan.
 */
class XenditWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->app->instance(XenditGateway::class, new FakeXenditGateway());
        config(['services.xendit.webhook_token' => 'test-webhook-token']);
    }

    private function makeHoldBooking(array $overrides = []): Booking
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar', 'name_en' => 'Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => true,
        ]);
        StayInventory::create(['room_type_id' => $room->id, 'date' => '2026-10-01', 'units_total' => 2, 'units_booked' => 1]);

        return Booking::create(array_merge([
            'code' => 'KOOKA-261001-TEST1',
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'hold', 'subtotal_idr' => 500000, 'tax_idr' => 55000, 'total_idr' => 555000,
            'invoice_expires_at' => now()->addMinutes(30),
        ], $overrides));
    }

    private function paidPayload(string $eventId, string $bookingCode): array
    {
        return [
            'id' => $eventId,
            'event' => 'invoice.paid',
            'external_id' => $bookingCode,
            'status' => 'PAID',
            'paid_amount' => 555000,
            'payment_method' => 'QRIS',
        ];
    }

    private function postWebhook(array $payload, ?string $token = 'test-webhook-token')
    {
        $headers = $token !== null ? ['x-callback-token' => $token] : [];

        return $this->postJson('/api/webhooks/xendit', $payload, $headers);
    }

    public function test_invoice_paid_transitions_hold_to_paid_and_sends_confirmation(): void
    {
        $booking = $this->makeHoldBooking();

        $response = $this->postWebhook($this->paidPayload('evt-1', $booking->code));

        $response->assertOk();
        $booking->refresh();
        $this->assertSame('paid', $booking->status);
        $this->assertNotNull($booking->paid_at);
        $this->assertSame('QRIS', $booking->payment_method);
        Notification::assertSentOnDemand(BookingConfirmed::class);
        $this->assertSame(1, XenditEvent::where('event_id', 'evt-1')->count());
        $this->assertNotNull(XenditEvent::where('event_id', 'evt-1')->value('processed_at'));
    }

    public function test_duplicate_event_id_is_ignored_and_side_effects_happen_only_once(): void
    {
        $booking = $this->makeHoldBooking();
        $payload = $this->paidPayload('evt-dup', $booking->code);

        $first = $this->postWebhook($payload);
        $second = $this->postWebhook($payload);

        $first->assertOk();
        $second->assertOk();
        $this->assertSame(1, XenditEvent::where('event_id', 'evt-dup')->count());
        Notification::assertSentOnDemandTimes(BookingConfirmed::class, 1);
    }

    public function test_invalid_callback_token_is_rejected_without_touching_booking(): void
    {
        $booking = $this->makeHoldBooking();

        $response = $this->postWebhook($this->paidPayload('evt-bad-token', $booking->code), token: 'wrong-token');

        $response->assertStatus(401);
        $booking->refresh();
        $this->assertSame('hold', $booking->status);
        $this->assertSame(0, XenditEvent::count());
    }

    public function test_missing_callback_token_is_rejected(): void
    {
        $booking = $this->makeHoldBooking();

        $response = $this->postWebhook($this->paidPayload('evt-no-token', $booking->code), token: null);

        $response->assertStatus(401);
        $this->assertSame(0, XenditEvent::count());
    }

    public function test_invoice_expired_arriving_after_already_paid_does_not_overwrite_status(): void
    {
        $booking = $this->makeHoldBooking(['status' => 'paid', 'paid_at' => now()]);

        $response = $this->postWebhook([
            'id' => 'evt-late-expired',
            'event' => 'invoice.expired',
            'external_id' => $booking->code,
            'status' => 'EXPIRED',
        ]);

        $response->assertOk();
        $booking->refresh();
        $this->assertSame('paid', $booking->status, 'Event invoice.expired yang datang terlambat tidak boleh menimpa status paid.');
    }

    public function test_invoice_expired_for_hold_booking_transitions_to_expired(): void
    {
        // Catatan: expireBooking() melepas stok lewat AvailabilityService::
        // release(), yang mencari baris booking_items terkait booking — di
        // test ini booking dibuat manual TANPA booking_items (fokus murni ke
        // transisi status), jadi release() tidak menemukan item apa pun
        // (aman, no-op) dan units_booked di StayInventory tetap seperti
        // semula. Pelepasan stok yang sungguhan sudah tercakup di alur
        // end-to-end BookingCreationTest + BookingHoldExpiryTest.
        $booking = $this->makeHoldBooking();

        $response = $this->postWebhook([
            'id' => 'evt-expired-1',
            'event' => 'invoice.expired',
            'external_id' => $booking->code,
        ]);

        $response->assertOk();
        $booking->refresh();
        $this->assertSame('expired', $booking->status);
    }

    public function test_unrecognized_event_type_does_not_crash_and_is_recorded(): void
    {
        $response = $this->postWebhook([
            'id' => 'evt-unknown-type',
            'event' => 'invoice.pending',
            'external_id' => 'KOOKA-000000-XXXXX',
        ]);

        $response->assertOk();
        $this->assertSame(1, XenditEvent::where('event_id', 'evt-unknown-type')->count());
    }

    public function test_payload_without_id_is_ignored_safely(): void
    {
        $response = $this->postJson('/api/webhooks/xendit', ['event' => 'invoice.paid', 'external_id' => 'KOOKA-000000-XXXXX'], ['x-callback-token' => 'test-webhook-token']);

        $response->assertOk();
        $this->assertSame(0, XenditEvent::count());
    }

    public function test_paid_webhook_for_booking_not_found_does_not_crash(): void
    {
        $response = $this->postWebhook($this->paidPayload('evt-no-booking', 'KOOKA-000000-NOPE'));

        $response->assertOk();
        $this->assertSame(1, XenditEvent::where('event_id', 'evt-no-booking')->count());
    }

    /**
     * Regresi bug 2026-07-05: payload webhook Invoice Xendit ASLI (dari
     * sandbox sungguhan) tidak punya field `event` sama sekali — hanya
     * `status` (PAID/EXPIRED/dst) di level atas, persis bentuk objek Invoice.
     * Fixture di atas (paidPayload()) pakai 'event' => 'invoice.paid' buatan
     * sendiri yang TIDAK merepresentasikan bentuk asli, jadi bug ini lolos
     * dari semua test sebelumnya. Test ini pakai bentuk payload asli (tanpa
     * `event`) supaya bug yang sama tidak lolos lagi.
     */
    private function realInvoicePaidPayload(string $eventId, string $bookingCode): array
    {
        return [
            'id' => $eventId,
            'external_id' => $bookingCode,
            'status' => 'PAID',
            'amount' => 555000,
            'paid_amount' => 555000,
            'payment_method' => 'BANK_TRANSFER',
            'payment_channel' => 'BCA',
            // SENGAJA tidak ada key 'event' — itulah bentuk asli webhook Invoice.
        ];
    }

    public function test_real_invoice_paid_payload_without_event_field_is_recognized(): void
    {
        $booking = $this->makeHoldBooking();

        $response = $this->postWebhook($this->realInvoicePaidPayload('evt-real-paid', $booking->code));

        $response->assertOk();
        $booking->refresh();
        $this->assertSame('paid', $booking->status);
        $this->assertNotNull($booking->paid_at);
        $this->assertSame('BANK_TRANSFER', $booking->payment_method);
    }

    public function test_real_invoice_expired_payload_without_event_field_is_recognized(): void
    {
        $booking = $this->makeHoldBooking();

        $response = $this->postWebhook([
            'id' => 'evt-real-expired',
            'external_id' => $booking->code,
            'status' => 'EXPIRED',
            // SENGAJA tidak ada key 'event'.
        ]);

        $response->assertOk();
        $booking->refresh();
        $this->assertSame('expired', $booking->status);
    }
}
