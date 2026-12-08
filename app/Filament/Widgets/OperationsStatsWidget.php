<?php

namespace App\Filament\Widgets;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\CleaningTask;
use App\Models\InventoryItem;
use App\Models\Refund;
use App\Models\Room;
use App\Models\StayInventory;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * ADMIN-PANEL.md §4 — 7 dari 8 widget dashboard (item 1 "Booking hari ini"
 * ada di TodaysBookingsWidget karena berbentuk daftar, bukan angka). Setiap
 * Stat dibangun KONDISIONAL sesuai role admin yang sedang login — bukan 7
 * widget class terpisah dengan canView() masing-masing, karena "dashboard
 * disesuaikan per role" di sini pada dasarnya SATU kumpulan kartu statistik
 * yang komposisinya berubah, bukan tujuh komponen independen.
 */
class OperationsStatsWidget extends StatsOverviewWidget
{
    // Tampil setelah TodaysBookingsWidget (sort 1) — kartu angka ringkas
    // sebagai pelengkap, bukan yang pertama dilihat.
    protected static ?int $sort = 2;

    // Sama seperti TodaysBookingsWidget — matikan lazy-load default Filament
    // 4 (CanBeLazy), queri di sini murah dan ini konten utama dashboard.
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        /** @var ?Admin $admin */
        $admin = Auth::guard('admin')->user();

        return (bool) $admin?->hasAnyRole(['Owner', 'Front Desk', 'Finance', 'Cleaning Staff']);
    }

    protected function getStats(): array
    {
        /** @var ?Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (! $admin) {
            return [];
        }

        $stats = [];

        // 2. Permintaan pembatalan tertunda — Owner.
        if ($admin->hasAnyRole(['Owner'])) {
            $pendingCancellations = CancellationRequest::where('status', 'pending')->count();
            $stats[] = Stat::make('Permintaan Pembatalan Tertunda', (string) $pendingCancellations)
                ->description('Menunggu keputusan approve/tolak')
                ->color($pendingCancellations > 0 ? 'warning' : 'success');
        }

        // 3. Cleaning tasks pending — Owner, Front Desk, Cleaning Staff.
        if ($admin->hasAnyRole(['Owner', 'Front Desk', 'Cleaning Staff'])) {
            $pendingCleaning = CleaningTask::where('status', 'pending')->count();
            $stats[] = Stat::make('Tugas Cleaning Pending', (string) $pendingCleaning)
                ->description('Belum ditandai selesai')
                ->color($pendingCleaning > 0 ? 'warning' : 'success');
        }

        // 4. Pendapatan bulan berjalan (IDR) + tren — Owner, Finance.
        // SEMENTARA DISEMBUNYIKAN (5 Jul 2026, permintaan user) sambil angka
        // final ditentukan — method revenueStat() tetap ada di bawah, tinggal
        // uncomment kalau sudah siap ditampilkan lagi.
        // if ($admin->hasAnyRole(['Owner', 'Finance'])) {
        //     $stats[] = $this->revenueStat();
        // }

        // 5. Okupansi kamar (hari ini) — Owner, Front Desk.
        // SEMENTARA DISEMBUNYIKAN (5 Jul 2026, permintaan user) — sama seperti
        // revenueStat() di atas, method occupancyStat() tetap ada di bawah.
        // if ($admin->hasAnyRole(['Owner', 'Front Desk'])) {
        //     $stats[] = $this->occupancyStat();
        // }

        // 6. Invoice Xendit pending (booking `hold`) — Owner.
        if ($admin->hasAnyRole(['Owner'])) {
            $pendingInvoices = Booking::where('status', 'hold')->count();
            $stats[] = Stat::make('Invoice Xendit Pending', (string) $pendingInvoices)
                ->description('Booking hold, menunggu bayar atau expired otomatis')
                ->color('gray');
        }

        // 7. Refund pending (manual_transfer belum ditandai selesai) — Owner, Finance.
        if ($admin->hasAnyRole(['Owner', 'Finance'])) {
            $pendingRefunds = Refund::where('method', 'manual_transfer')->where('status', '!=', 'completed')->count();
            $stats[] = Stat::make('Refund Manual Pending', (string) $pendingRefunds)
                ->description('Transfer manual belum ditandai selesai')
                ->color($pendingRefunds > 0 ? 'warning' : 'success');
        }

        // 8. Stok menipis — Owner, Finance.
        if ($admin->hasAnyRole(['Owner', 'Finance'])) {
            $lowStock = InventoryItem::query()
                ->where('active', true)
                ->whereNotNull('min_threshold')
                ->whereColumn('current_stock', '<=', 'min_threshold')
                ->count();
            $stats[] = Stat::make('Stok Menipis', (string) $lowStock)
                ->description('Item di bawah ambang minimum')
                ->color($lowStock > 0 ? 'danger' : 'success');
        }

        return $stats;
    }

    /**
     * "Pendapatan" = total_idr booking yang `paid_at`-nya jatuh di bulan
     * berjalan (mengikuti kapan tamu BENAR-BENAR bayar, bukan kapan booking
     * dibuat) — angka KOTOR, belum dipotong refund (netting itu bagian
     * laporan Laba-Rugi, di luar cakupan "dashboard dulu" yang diminta user,
     * lihat IMPLEMENTATION-PLAN.md Tahap 11).
     */
    private function revenueStat(): Stat
    {
        $now = CarbonImmutable::now();
        $current = $this->revenueForMonth($now);
        $previous = $this->revenueForMonth($now->subMonthNoOverflow());

        $description = $previous > 0
            ? sprintf('%+.1f%% vs bulan lalu', (($current - $previous) / $previous) * 100)
            : 'Tidak ada data bulan lalu untuk perbandingan';

        return Stat::make('Pendapatan Bulan Ini', 'Rp '.number_format($current, 0, ',', '.'))
            ->description($description)
            ->descriptionIcon($current >= $previous ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
            ->color($current >= $previous ? 'success' : 'danger')
            ->chart($this->monthlyRevenueSeries(6));
    }

    private function revenueForMonth(CarbonImmutable $month): int
    {
        return (int) Booking::query()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$month->startOfMonth(), $month->endOfMonth()])
            ->sum('total_idr');
    }

    /** @return array<int, float> */
    private function monthlyRevenueSeries(int $months): array
    {
        $now = CarbonImmutable::now();

        return collect(range($months - 1, 0))
            ->map(fn (int $i) => (float) $this->revenueForMonth($now->subMonthsNoOverflow($i)))
            ->all();
    }

    /**
     * Okupansi HARI INI = unit terpakai / total unit kamar aktif. Total
     * dihitung dari `rooms.default_units` (bukan cuma dari baris
     * `stay_inventory` yang sudah ada — baris itu lazy-init, tidak semua
     * tanggal/kamar sudah punya baris, lihat AvailabilityService), sementara
     * unit terpakai diambil dari `stay_inventory.units_booked` hari ini
     * (default 0 kalau baris belum ada).
     */
    private function occupancyStat(): Stat
    {
        $today = CarbonImmutable::now()->toDateString();

        $totalUnits = (int) Room::query()->where('active', true)->sum('default_units');
        $bookedUnits = (int) StayInventory::query()->where('date', $today)->sum('units_booked');

        $percent = $totalUnits > 0 ? round(min($bookedUnits / $totalUnits, 1) * 100, 1) : 0.0;

        return Stat::make('Okupansi Hari Ini', "{$percent}%")
            ->description("{$bookedUnits} dari {$totalUnits} unit terisi")
            ->color($percent >= 90 ? 'danger' : ($percent >= 60 ? 'warning' : 'success'));
    }
}
