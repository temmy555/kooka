<?php

namespace App\Support;

use App\Models\PriceOverride;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;

/**
 * ERD.md §2 / BOOKING-FLOW.md §9 — resolusi harga EFEKTIF per tanggal dari
 * `price_overrides`. Dipisah dari model PriceOverride supaya
 * BookingService bisa mengambil daftar override SEKALI per bookable
 * (PriceOverride::activeOverridesFor()) lalu resolveForDate() dipanggil
 * berkali-kali (satu per malam booking multi-malam) TANPA query DB
 * berulang — penting karena §9.2 mewajibkan kalkulasi PER MALAM untuk
 * booking yang melintasi periode promo.
 */
class PricingResolver
{
    /**
     * Ambil override sekaligus lalu resolve untuk SATU tanggal — dipakai
     * pemanggil yang hanya butuh satu titik waktu (mis. kartu katalog di
     * situs publik menampilkan harga "hari ini"). Untuk booking multi-malam,
     * pemanggil (BookingService) sebaiknya panggil
     * PriceOverride::activeOverridesFor() SEKALI lalu resolveForDate()
     * berkali-kali sendiri, bukan lewat method ini.
     *
     * @return array{price_idr: int, override: ?PriceOverride}
     */
    public static function effectivePriceForDate(
        string $bookableType,
        int $bookableId,
        DateTimeInterface|string $date,
        int $basePriceIdr,
    ): array {
        $overrides = PriceOverride::activeOverridesFor($bookableType, $bookableId);

        return self::resolveForDate($overrides, $date, $basePriceIdr);
    }

    /**
     * @param  Collection<int, PriceOverride>  $overrides  Sudah diurutkan priority desc, id desc (activeOverridesFor()).
     * @return array{price_idr: int, override: ?PriceOverride}
     */
    public static function resolveForDate(Collection $overrides, DateTimeInterface|string $date, int $basePriceIdr): array
    {
        $day = CarbonImmutable::parse($date)->toDateString();

        /** @var ?PriceOverride $winner */
        $winner = $overrides->first(function (PriceOverride $override) use ($day) {
            $afterStart = $override->date_start === null || $override->date_start->toDateString() <= $day;
            $beforeEnd = $override->date_end === null || $override->date_end->toDateString() >= $day;

            return $afterStart && $beforeEnd;
        });

        return [
            'price_idr' => $winner?->override_price_idr ?? $basePriceIdr,
            'override' => $winner,
        ];
    }
}
