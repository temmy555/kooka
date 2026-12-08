<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\CancellationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API-CONTRACT.md §5 — POST /api/v1/bookings/{code}/cancel-request. */
class CancellationRequestApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(array $overrides = []): Booking
    {
        return Booking::create(array_merge([
            'code' => 'KOOKA-260901-ABCDE',
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'paid', 'subtotal_idr' => 1_000_000, 'tax_idr' => 110_000, 'total_idr' => 1_110_000,
            'payment_method' => 'BANK_TRANSFER',
        ], $overrides));
    }

    public function test_guest_can_submit_cancellation_request(): void
    {
        $booking = $this->makeBooking();

        $response = $this->postJson("/api/v1/bookings/{$booking->code}/cancel-request", [
            'email' => 'jane@example.com',
            'reason' => 'Rencana perjalanan berubah',
        ]);

        $response->assertOk();
        $response->assertJsonPath('status', 'cancel_requested');
        $this->assertSame(1, CancellationRequest::where('booking_id', $booking->id)->where('status', 'pending')->count());
        $this->assertSame('Rencana perjalanan berubah', CancellationRequest::first()->reason);
    }

    public function test_wrong_email_returns_generic_404(): void
    {
        $booking = $this->makeBooking();

        $response = $this->postJson("/api/v1/bookings/{$booking->code}/cancel-request", [
            'email' => 'wrong@example.com',
            'reason' => 'Alasan apa saja',
        ]);

        $response->assertStatus(404);
        $response->assertJsonPath('error.code', 'BOOKING_NOT_FOUND');
        $this->assertSame(0, CancellationRequest::count());
    }

    public function test_unknown_booking_code_returns_same_generic_404(): void
    {
        $response = $this->postJson('/api/v1/bookings/KOOKA-000000-NOPE/cancel-request', [
            'email' => 'jane@example.com',
            'reason' => 'Alasan apa saja',
        ]);

        $response->assertStatus(404);
        $response->assertJsonPath('error.code', 'BOOKING_NOT_FOUND');
    }

    public function test_duplicate_pending_request_returns_409(): void
    {
        $booking = $this->makeBooking();
        CancellationRequest::create([
            'booking_id' => $booking->id, 'reason' => 'Request pertama',
            'requested_at' => now(), 'status' => 'pending',
        ]);

        $response = $this->postJson("/api/v1/bookings/{$booking->code}/cancel-request", [
            'email' => 'jane@example.com',
            'reason' => 'Request kedua',
        ]);

        $response->assertStatus(409);
        $response->assertJsonPath('error.code', 'CANCELLATION_NOT_ALLOWED');
        $this->assertSame(1, CancellationRequest::count());
    }

    public function test_cannot_request_cancellation_for_checked_out_booking(): void
    {
        $booking = $this->makeBooking(['status' => 'checked_out']);

        $response = $this->postJson("/api/v1/bookings/{$booking->code}/cancel-request", [
            'email' => 'jane@example.com',
            'reason' => 'Alasan apa saja',
        ]);

        $response->assertStatus(409);
        $this->assertSame(0, CancellationRequest::count());
    }

    public function test_validates_required_fields(): void
    {
        $booking = $this->makeBooking();

        $response = $this->postJson("/api/v1/bookings/{$booking->code}/cancel-request", []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email', 'reason']);
    }
}
