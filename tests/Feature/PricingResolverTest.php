<?php

namespace Tests\Feature;

use App\Models\PriceOverride;
use App\Models\Room;
use App\Support\PricingResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ERD.md §2 / BOOKING-FLOW.md §9 — resolusi harga efektif dari
 * `price_overrides`. Tes ini murni level Support/Model, TANPA lewat HTTP
 * (lihat tests/Feature/Booking/DynamicPricingBookingTest.php untuk alur
 * booking penuh + nightly_breakdown).
 */
class PricingResolverTest extends TestCase
{
    use RefreshDatabase;

    private function makeRoom(int $priceIdr = 500000): Room
    {
        return Room::create([
            'type' => 'room_'.uniqid(),
            'name_id' => 'Kamar Test', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-',
            'price_idr' => $priceIdr, 'capacity' => 2, 'beds' => 1,
            'default_units' => 2, 'active' => true,
        ]);
    }

    private function makeOverride(Room $room, array $overrides = []): PriceOverride
    {
        return PriceOverride::create(array_merge([
            'bookable_type' => 'room',
            'bookable_id' => $room->id,
            'label' => 'Promo Test',
            'override_price_idr' => 350000,
            'date_start' => '2026-08-01',
            'date_end' => '2026-08-05',
            'show_strikethrough' => true,
            'priority' => 0,
            'active' => true,
        ], $overrides));
    }

    public function test_returns_base_price_when_no_override_exists(): void
    {
        $room = $this->makeRoom(500000);

        $result = PricingResolver::effectivePriceForDate('room', $room->id, '2026-08-03', $room->price_idr);

        $this->assertSame(500000, $result['price_idr']);
        $this->assertNull($result['override']);
    }

    public function test_active_override_within_range_wins(): void
    {
        $room = $this->makeRoom(500000);
        $this->makeOverride($room);

        $result = PricingResolver::effectivePriceForDate('room', $room->id, '2026-08-03', $room->price_idr);

        $this->assertSame(350000, $result['price_idr']);
        $this->assertNotNull($result['override']);
        $this->assertSame('Promo Test', $result['override']->label);
    }

    public function test_date_outside_range_falls_back_to_base_price(): void
    {
        $room = $this->makeRoom(500000);
        $this->makeOverride($room);

        $before = PricingResolver::effectivePriceForDate('room', $room->id, '2026-07-31', $room->price_idr);
        $after = PricingResolver::effectivePriceForDate('room', $room->id, '2026-08-06', $room->price_idr);

        $this->assertSame(500000, $before['price_idr']);
        $this->assertSame(500000, $after['price_idr']);
    }

    public function test_null_date_start_and_end_apply_always(): void
    {
        $room = $this->makeRoom(500000);
        $this->makeOverride($room, ['date_start' => null, 'date_end' => null]);

        $farFuture = PricingResolver::effectivePriceForDate('room', $room->id, '2030-01-01', $room->price_idr);

        $this->assertSame(350000, $farFuture['price_idr']);
    }

    public function test_inactive_override_is_ignored(): void
    {
        $room = $this->makeRoom(500000);
        $this->makeOverride($room, ['active' => false]);

        $result = PricingResolver::effectivePriceForDate('room', $room->id, '2026-08-03', $room->price_idr);

        $this->assertSame(500000, $result['price_idr']);
        $this->assertNull($result['override']);
    }

    public function test_highest_priority_wins_on_overlap(): void
    {
        $room = $this->makeRoom(500000);
        $this->makeOverride($room, ['label' => 'Low Priority', 'override_price_idr' => 400000, 'priority' => 1]);
        $this->makeOverride($room, ['label' => 'High Priority', 'override_price_idr' => 300000, 'priority' => 10]);

        $result = PricingResolver::effectivePriceForDate('room', $room->id, '2026-08-03', $room->price_idr);

        $this->assertSame(300000, $result['price_idr']);
        $this->assertSame('High Priority', $result['override']->label);
    }

    public function test_seasonal_price_increase_without_strikethrough(): void
    {
        $room = $this->makeRoom(500000);
        $this->makeOverride($room, [
            'label' => 'Harga Malam Tahun Baru',
            'override_price_idr' => 900000,
            'show_strikethrough' => false,
        ]);

        $result = PricingResolver::effectivePriceForDate('room', $room->id, '2026-08-03', $room->price_idr);

        $this->assertSame(900000, $result['price_idr']);
        $this->assertFalse($result['override']->show_strikethrough);
    }

    public function test_resolve_for_date_reuses_preloaded_overrides_without_extra_query(): void
    {
        $room = $this->makeRoom(500000);
        $this->makeOverride($room);

        $overrides = PriceOverride::activeOverridesFor('room', $room->id);

        $inRange = PricingResolver::resolveForDate($overrides, '2026-08-02', $room->price_idr);
        $outOfRange = PricingResolver::resolveForDate($overrides, '2026-09-01', $room->price_idr);

        $this->assertSame(350000, $inRange['price_idr']);
        $this->assertSame(500000, $outOfRange['price_idr']);
    }
}
