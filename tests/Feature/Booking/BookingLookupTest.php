<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Room;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API-CONTRACT.md §4 — POST /api/v1/bookings/lookup (Kelola Pesanan). */
class BookingLookupTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(array $overrides = []): Booking
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => true,
        ]);
        $service = Service::create([
            'name_id' => 'Layanan Uji', 'name_en' => 'Test Service',
            'desc_id' => '-', 'desc_en' => '-', 'unit' => 'hour',
            'price_idr' => 100000, 'capacity' => 3, 'active' => true,
        ]);

        $booking = Booking::create(array_merge([
            'code' => 'KOOKA-260901-ABCDE',
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'paid', 'subtotal_idr' => 1_200_000, 'tax_idr' => 132_000, 'total_idr' => 1_332_000,
            'display_currency' => 'SGD', 'display_total' => 122.5,
        ], $overrides));

        $booking->items()->create([
            'bookable_type' => 'room', 'bookable_id' => $room->id, 'unit' => 'night',
            'qty' => 2, 'price_idr' => 500000, 'subtotal_idr' => 1_000_000,
            'schedule_json' => ['checkin' => '2026-09-01', 'checkout' => '2026-09-03'],
        ]);
        $booking->items()->create([
            'bookable_type' => 'service', 'bookable_id' => $service->id, 'unit' => 'hour',
            'qty' => 2, 'price_idr' => 100000, 'subtotal_idr' => 200_000,
            'schedule_json' => ['date' => '2026-09-01', 'time' => '10:00'],
        ]);

        return $booking;
    }

    public function test_found_returns_full_booking_detail(): void
    {
        $this->makeBooking();

        $response = $this->postJson('/api/v1/bookings/lookup', [
            'code' => 'kooka-260901-abcde', // huruf kecil -> tetap ditemukan
            'email' => 'JANE@EXAMPLE.COM', // beda kapital -> tetap dianggap cocok
        ]);

        $response->assertOk();
        $response->assertJsonPath('booking_code', 'KOOKA-260901-ABCDE');
        $response->assertJsonPath('status', 'paid');
        $response->assertJsonPath('guest_name', 'Jane Tan');
        $response->assertJsonPath('total_idr', 1_332_000);
        $response->assertJsonPath('can_request_cancellation', true);
        // Check-in 2026-09-01 jauh dari "hari ini" (sandbox test env berjalan
        // Jul 2026) -> tier RefundPolicy 100%, estimasi = total penuh.
        $response->assertJsonPath('cancellation_refund_estimate.percentage', 100);
        $response->assertJsonPath('cancellation_refund_estimate.amount_idr', 1_332_000);
        $response->assertJsonCount(2, 'items');
        $response->assertJsonPath('items.0.name.id', 'Kamar Uji');
        $response->assertJsonPath('items.0.name.en', 'Test Room');
        $response->assertJsonPath('items.0.checkin', '2026-09-01');
        $response->assertJsonPath('items.1.name.id', 'Layanan Uji');
        $response->assertJsonPath('items.1.date', '2026-09-01');
    }

    public function test_wrong_email_returns_generic_404(): void
    {
        $this->makeBooking();

        $response = $this->postJson('/api/v1/bookings/lookup', [
            'code' => 'KOOKA-260901-ABCDE',
            'email' => 'wrong@example.com',
        ]);

        $response->assertStatus(404);
        $response->assertJsonPath('error.code', 'BOOKING_NOT_FOUND');
    }

    public function test_wrong_code_returns_same_generic_404_message(): void
    {
        $this->makeBooking();

        $withWrongCode = $this->postJson('/api/v1/bookings/lookup', [
            'code' => 'KOOKA-000000-NOPE',
            'email' => 'jane@example.com',
        ]);
        $withWrongEmail = $this->postJson('/api/v1/bookings/lookup', [
            'code' => 'KOOKA-260901-ABCDE',
            'email' => 'wrong@example.com',
        ]);

        // API-CONTRACT.md §4 — pesan HARUS identik supaya tidak bisa dipakai
        // menebak mana yang salah (kode vs email), mencegah enumerasi kode.
        $withWrongCode->assertStatus(404);
        $withWrongEmail->assertStatus(404);
        $this->assertSame($withWrongCode->json('error.message'), $withWrongEmail->json('error.message'));
    }

    public function test_validates_required_fields(): void
    {
        $response = $this->postJson('/api/v1/bookings/lookup', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['code', 'email']);
    }

    public function test_can_request_cancellation_is_false_when_checked_out(): void
    {
        $this->makeBooking(['status' => 'checked_out']);

        $response = $this->postJson('/api/v1/bookings/lookup', [
            'code' => 'KOOKA-260901-ABCDE',
            'email' => 'jane@example.com',
        ]);

        $response->assertOk();
        $response->assertJsonPath('can_request_cancellation', false);
    }

    public function test_can_request_cancellation_is_false_when_pending_request_exists(): void
    {
        $booking = $this->makeBooking();
        CancellationRequest::create([
            'booking_id' => $booking->id,
            'reason' => 'Rencana berubah',
            'requested_at' => now(),
            'status' => 'pending',
        ]);

        $response = $this->postJson('/api/v1/bookings/lookup', [
            'code' => 'KOOKA-260901-ABCDE',
            'email' => 'jane@example.com',
        ]);

        $response->assertOk();
        $response->assertJsonPath('can_request_cancellation', false);
    }

    public function test_can_request_cancellation_is_true_when_rejected_request_exists(): void
    {
        // Request yang sudah DITOLAK bukan penghalang mengajukan lagi —
        // hanya request yang masih `pending` yang memblokir.
        $booking = $this->makeBooking();
        CancellationRequest::create([
            'booking_id' => $booking->id,
            'reason' => 'Rencana berubah',
            'requested_at' => now(),
            'status' => 'rejected',
        ]);

        $response = $this->postJson('/api/v1/bookings/lookup', [
            'code' => 'KOOKA-260901-ABCDE',
            'email' => 'jane@example.com',
        ]);

        $response->assertOk();
        $response->assertJsonPath('can_request_cancellation', true);
    }

    public function test_cancellation_refund_estimate_reflects_current_tier(): void
    {
        // "Hari ini" dikunci ke tanggal tetap supaya assersi tier tidak
        // bergantung pada kapan test suite ini benar-benar dijalankan
        // (App\Support\RefundPolicy::estimateForBookingNow() pakai now()).
        CarbonImmutable::setTestNowAndTimezone('2026-08-30'); // H-2 dari check-in 2026-09-01 -> tier 25%
        $this->makeBooking();

        $response = $this->postJson('/api/v1/bookings/lookup', [
            'code' => 'KOOKA-260901-ABCDE',
            'email' => 'jane@example.com',
        ]);

        $response->assertOk();
        $response->assertJsonPath('cancellation_refund_estimate.days_before_checkin', 2);
        $response->assertJsonPath('cancellation_refund_estimate.percentage', 25);
        $response->assertJsonPath('cancellation_refund_estimate.amount_idr', 333_000); // 1_332_000 * 25%

        CarbonImmutable::setTestNow();
    }

    public function test_cancellation_refund_estimate_is_null_when_not_eligible(): void
    {
        $this->makeBooking(['status' => 'checked_out']);

        $response = $this->postJson('/api/v1/bookings/lookup', [
            'code' => 'KOOKA-260901-ABCDE',
            'email' => 'jane@example.com',
        ]);

        $response->assertOk();
        $response->assertJsonPath('cancellation_refund_estimate', null);
    }
}
