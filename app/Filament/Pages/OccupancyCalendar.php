<?php

namespace App\Filament\Pages;

use App\Models\Room;
use App\Models\StayInventory;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

// ADMIN-PANEL.md §3.4 — "kalender visual" okupansi DASAR: units_booked/
// units_total per tipe kamar per hari, jendela 14 hari, bisa digeser per
// minggu. Murni baca (sama seperti AvailabilityService::checkAvailability):
// tanggal yang belum punya baris stay_inventory dianggap penuh tersedia
// (default_units), TIDAK membuat baris di sini.
class OccupancyCalendar extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Ketersediaan';

    protected static ?string $navigationLabel = 'Kalender Okupansi';

    protected static ?string $title = 'Kalender Okupansi';

    protected string $view = 'filament.pages.occupancy-calendar';

    public int $weekOffset = 0;

    protected int $windowDays = 14;

    public function previousWeek(): void
    {
        $this->weekOffset--;
    }

    public function nextWeek(): void
    {
        $this->weekOffset++;
    }

    public function resetWindow(): void
    {
        $this->weekOffset = 0;
    }

    /** @return array<int, string> */
    protected function dateStrings(): array
    {
        $start = CarbonImmutable::today()->addWeeks($this->weekOffset);

        return collect(range(0, $this->windowDays - 1))
            ->map(fn (int $i) => $start->addDays($i)->toDateString())
            ->all();
    }

    /**
     * Metadata per kolom tanggal (dipisah dari data sel supaya header tabel
     * bisa menyorot hari ini/akhir pekan tanpa parsing ulang string tanggal
     * di Blade).
     *
     * @return array<int, array{date: string, day: string, dayNum: string, month: string, isToday: bool, isWeekend: bool}>
     */
    public function getDates(): array
    {
        $today = CarbonImmutable::today()->toDateString();

        return collect($this->dateStrings())->map(function (string $date) use ($today) {
            $carbon = CarbonImmutable::parse($date);

            return [
                'date' => $date,
                'day' => $carbon->translatedFormat('D'),
                'dayNum' => $carbon->format('d'),
                'month' => $carbon->translatedFormat('M'),
                'isToday' => $date === $today,
                'isWeekend' => $carbon->isWeekend(),
            ];
        })->all();
    }

    /**
     * @return array<int, array{room: Room, cells: array<string, array{booked: int, total: int, remaining: int, percent: int}>}>
     */
    public function getRows(): array
    {
        $dates = $this->dateStrings();
        $rooms = Room::query()->where('active', true)->orderBy('name_id')->get();

        $existing = StayInventory::query()
            ->whereIn('room_type_id', $rooms->pluck('id'))
            ->whereIn('date', $dates)
            ->get()
            ->groupBy('room_type_id');

        return $rooms->map(function (Room $room) use ($dates, $existing) {
            $rowsByDate = ($existing->get($room->id) ?? collect())
                ->keyBy(fn (StayInventory $r) => $r->date->toDateString());

            $cells = collect($dates)->mapWithKeys(function (string $date) use ($room, $rowsByDate) {
                $row = $rowsByDate->get($date);
                $booked = $row->units_booked ?? 0;
                $total = $row->units_total ?? $room->default_units;
                $total = max($total, 1); // cegah div-by-zero kalau default_units belum diisi admin

                return [$date => [
                    'booked' => $booked,
                    'total' => $total,
                    'remaining' => $total - $booked,
                    'percent' => (int) round(min($booked / $total, 1) * 100),
                ]];
            })->all();

            return ['room' => $room, 'cells' => $cells];
        })->all();
    }

    /**
     * Ringkasan cepat untuk hari ini saja — dipakai kartu statistik di atas
     * tabel supaya Owner tidak perlu memindai seluruh grid untuk pertanyaan
     * paling umum: "hari ini penuh atau tidak".
     *
     * @return array{totalUnits: int, bookedToday: int, fullyBookedRooms: int, totalRooms: int}
     */
    public function getSummary(): array
    {
        $rows = $this->getRows();
        $today = CarbonImmutable::today()->toDateString();

        $totalUnits = 0;
        $bookedToday = 0;
        $fullyBookedRooms = 0;

        foreach ($rows as $row) {
            $cell = $row['cells'][$today] ?? null;
            if (! $cell) {
                continue;
            }
            $totalUnits += $cell['total'];
            $bookedToday += $cell['booked'];
            if ($cell['remaining'] <= 0) {
                $fullyBookedRooms++;
            }
        }

        return [
            'totalUnits' => $totalUnits,
            'bookedToday' => $bookedToday,
            'fullyBookedRooms' => $fullyBookedRooms,
            'totalRooms' => count($rows),
        ];
    }
}
