<?php

namespace App\Filament\Widgets;

use App\Models\Admin;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * ADMIN-PANEL.md §4 item 1 — "Booking hari ini: check-in & check-out yang
 * perlu ditindaklanjuti". Ini satu-satunya widget dashboard yang berbentuk
 * daftar tindakan (bukan angka/badge seperti 7 item lain — lihat
 * OperationsStatsWidget), makanya dibuat widget kustom dengan view sendiri,
 * bukan StatsOverviewWidget.
 *
 * Tambahan (5 Jul 2026, permintaan user): daftar ke-3 "Persiapan Check-in
 * 3 Hari ke Depan" (H+1 s/d H+3, TIDAK termasuk hari ini — sudah ada di
 * daftar "Perlu Check-in Hari Ini" supaya tidak dobel) supaya Front Desk/
 * Owner bisa menyiapkan kamar atau follow-up tamu (konfirmasi jam
 * kedatangan, dsb.) sebelum hari-H, bukan cuma reaktif di hari kedatangan.
 *
 * Kandidat diambil per STATUS dulu (bounded query, sesuai skala guesthouse
 * kecil di proyek ini), lalu tanggal checkin/checkout dicocokkan ke "hari
 * ini"/rentang di PHP dari `schedule_json` — pola yang SAMA dengan
 * BookingsTable::nearest_checkin / RefundPolicy::daysBeforeCheckin, karena
 * `schedule_json` adalah kolom JSON yang tidak nyaman dikueri langsung lewat
 * SQL portabel (SQLite vs Postgres).
 */
class TodaysBookingsWidget extends Widget
{
    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.todays-bookings-widget';

    // Filament 4 widget DEFAULT lazy-load (baru render setelah client-side
    // `x-intersect` terpicu, lihat CanBeLazy::$isLazy) — dimatikan di sini
    // karena queri-nya murah (bounded by status) dan ini konten OPERASIONAL
    // paling penting di dashboard, tidak boleh "flash lalu muncul".
    protected static bool $isLazy = false;

    // Tampil PALING ATAS (setelah AccountWidget/FilamentInfoWidget bawaan
    // Filament di sort -3/-2) — daftar tindakan hari ini paling relevan
    // dilihat duluan, sebelum kartu statistik OperationsStatsWidget (sort 2).
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        /** @var ?Admin $admin */
        $admin = Auth::guard('admin')->user();

        return (bool) $admin?->hasAnyRole(['Owner', 'Front Desk']);
    }

    /**
     * @return array{needCheckIn: Collection, needCheckOut: Collection, upcomingCheckIns: Collection}
     */
    protected function getViewData(): array
    {
        $today = CarbonImmutable::now()->toDateString();

        $needCheckIn = Booking::query()
            ->whereIn('status', ['paid', 'confirmed'])
            ->with('items')
            ->get()
            ->filter(function (Booking $booking) use ($today) {
                $checkin = $booking->items
                    ->pluck('schedule_json.checkin')
                    ->filter()
                    ->sort()
                    ->first();

                return $checkin === $today;
            })
            ->values();

        $needCheckOut = Booking::query()
            ->where('status', 'checked_in')
            ->with('items')
            ->get()
            ->filter(function (Booking $booking) use ($today) {
                $checkout = $booking->items
                    ->pluck('schedule_json.checkout')
                    ->filter()
                    ->sort()
                    ->last();

                return $checkout === $today;
            })
            ->values();

        return [
            'needCheckIn' => $needCheckIn,
            'needCheckOut' => $needCheckOut,
            'upcomingCheckIns' => $this->upcomingCheckIns($today),
        ];
    }

    /**
     * "Persiapan Check-in 3 Hari ke Depan" — H+1 s/d H+3, SENGAJA tidak
     * termasuk hari ini (sudah di `needCheckIn`, supaya tidak dobel).
     * Dipakai Front Desk/Owner untuk follow-up tamu (konfirmasi jam
     * kedatangan, dsb.) atau menyiapkan kamar sebelum hari-H.
     *
     * @return Collection<int, array{booking: Booking, checkin: string, daysAway: int, roomNames: string}>
     */
    private function upcomingCheckIns(string $today): Collection
    {
        $windowStart = CarbonImmutable::parse($today)->addDay()->toDateString();
        $windowEnd = CarbonImmutable::parse($today)->addDays(3)->toDateString();

        return Booking::query()
            ->whereIn('status', ['paid', 'confirmed'])
            ->with('items')
            ->get()
            ->map(function (Booking $booking) {
                $roomItems = $booking->items->where('bookable_type', 'room');
                $checkin = $roomItems->pluck('schedule_json.checkin')->filter()->sort()->first();

                if (! $checkin) {
                    return null;
                }

                $roomNames = $roomItems
                    ->map(fn ($item) => $item->bookable()?->name_id)
                    ->filter()
                    ->unique()
                    ->implode(', ');

                return [
                    'booking' => $booking,
                    'checkin' => $checkin,
                    'roomNames' => $roomNames,
                ];
            })
            ->filter()
            ->filter(fn (array $row) => $row['checkin'] >= $windowStart && $row['checkin'] <= $windowEnd)
            ->sortBy('checkin')
            ->map(function (array $row) use ($today) {
                $row['daysAway'] = (int) CarbonImmutable::parse($today)->diffInDays(CarbonImmutable::parse($row['checkin']));

                return $row;
            })
            ->values();
    }
}
