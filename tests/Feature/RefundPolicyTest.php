<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Room;
use App\Support\RefundPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * App\Support\RefundPolicy — kebijakan refund SEMENTARA (PRD.md §12 poin 1,
 * lihat memori `kooka-refund-deferred`). Test ini mengunci PERILAKU tier
 * yang sedang berlaku sekarang, bukan memvalidasi angka bisnis final.
 */
class RefundPolicyTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('tierProvider')]
    public function test_percentage_for_various_days_before_checkin(int $days, int $expectedPercentage): void
    {
        $this->assertSame($expectedPercentage, RefundPolicy::percentageFor($days));
    }

    public static function tierProvider(): array
    {
        return [
            'jauh sebelum check-in (H-30)' => [30, 100],
            'tepat di batas tier tertinggi (H-7)' => [7, 100],
            'sehari sebelum batas tertinggi (H-6)' => [6, 50],
            'tepat di batas tier tengah (H-3)' => [3, 50],
            'sehari sebelum batas tengah (H-2)' => [2, 25],
            'tepat di batas tier terendah (H-1)' => [1, 25],
            'hari-H (H-0)' => [0, 0],
            'setelah check-in (no-show, negatif)' => [-2, 0],
        ];
    }

    private function makeBookingWithCheckin(string $checkinDate): Booking
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => true,
        ]);

        $booking = Booking::create([
            'code' => 'KOOKA-'.uniqid(),
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'paid', 'subtotal_idr' => 1_000_000, 'tax_idr' => 110_000, 'total_idr' => 1_110_000,
        ]);

        $booking->items()->create([
            'bookable_type' => 'room', 'bookable_id' => $room->id, 'unit' => 'night',
            'qty' => 1, 'price_idr' => 500000, 'subtotal_idr' => 1_000_000,
            'schedule_json' => ['checkin' => $checkinDate, 'checkout' => CarbonImmutable::parse($checkinDate)->addDay()->toDateString()],
        ]);

        return $booking->fresh('items');
    }

    public function test_days_before_checkin_computed_from_requested_at_not_now(): void
    {
        $booking = $this->makeBookingWithCheckin('2026-09-10');

        // requested_at sengaja BUKAN "now()" -- membuktikan perhitungan
        // dasarnya requested_at, bukan waktu admin approve/waktu test jalan.
        $requestedAt = CarbonImmutable::parse('2026-09-05'); // H-5 dari check-in

        $this->assertSame(5, RefundPolicy::daysBeforeCheckin($booking, $requestedAt));
        $this->assertSame(50, RefundPolicy::percentageFor(5));
    }

    public function test_amount_for_applies_percentage_to_booking_total(): void
    {
        $booking = $this->makeBookingWithCheckin('2026-09-10');
        $request = CancellationRequest::create([
            'booking_id' => $booking->id,
            'reason' => 'Uji policy',
            'requested_at' => CarbonImmutable::parse('2026-09-01'), // H-9 -> tier 100%
            'status' => 'pending',
        ]);

        $this->assertSame(1_110_000, RefundPolicy::amountFor($request));
    }

    public function test_amount_for_partial_tier_rounds_to_nearest_rupiah(): void
    {
        $booking = $this->makeBookingWithCheckin('2026-09-10');
        $request = CancellationRequest::create([
            'booking_id' => $booking->id,
            'reason' => 'Uji policy partial',
            'requested_at' => CarbonImmutable::parse('2026-09-08'), // H-2 -> tier 25%
            'status' => 'pending',
        ]);

        // 1_110_000 * 25% = 277_500 (bulat, tidak butuh pembulatan khusus).
        $this->assertSame(277_500, RefundPolicy::amountFor($request));
    }

    public function test_estimate_for_booking_now_uses_explicit_reference_date(): void
    {
        $booking = $this->makeBookingWithCheckin('2026-09-10');

        $estimate = RefundPolicy::estimateForBookingNow($booking, CarbonImmutable::parse('2026-09-05')); // H-5 -> tier 50%

        $this->assertSame(5, $estimate['days_before_checkin']);
        $this->assertSame(50, $estimate['percentage']);
        $this->assertSame(555_000, $estimate['amount_idr']); // 1_110_000 * 50%
    }

    public function test_estimate_for_booking_now_defaults_to_current_time_when_no_reference_given(): void
    {
        CarbonImmutable::setTestNowAndTimezone('2026-09-08'); // H-2 dari check-in 2026-09-10 -> tier 25%
        $booking = $this->makeBookingWithCheckin('2026-09-10');

        $estimate = RefundPolicy::estimateForBookingNow($booking);

        $this->assertSame(2, $estimate['days_before_checkin']);
        $this->assertSame(25, $estimate['percentage']);
        $this->assertSame(277_500, $estimate['amount_idr']);

        CarbonImmutable::setTestNow();
    }

    public function test_days_before_checkin_returns_zero_when_no_schedule_date_found(): void
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => true,
        ]);
        $booking = Booking::create([
            'code' => 'KOOKA-'.uniqid(),
            'guest_name' => 'Jane Tan', 'guest_email' => 'jane@example.com', 'guest_phone' => '+65 8123 4567',
            'status' => 'paid', 'subtotal_idr' => 1_000_000, 'tax_idr' => 110_000, 'total_idr' => 1_110_000,
        ]);
        $booking->items()->create([
            'bookable_type' => 'room', 'bookable_id' => $room->id, 'unit' => 'night',
            'qty' => 1, 'price_idr' => 500000, 'subtotal_idr' => 1_000_000,
            'schedule_json' => [], // tidak ada checkin/date sama sekali
        ]);
        $booking = $booking->fresh('items');

        $this->assertSame(0, RefundPolicy::daysBeforeCheckin($booking, CarbonImmutable::now()));
    }
}
