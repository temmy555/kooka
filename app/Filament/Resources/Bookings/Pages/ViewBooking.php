<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Tables\BookingsTable;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        // ADMIN-PANEL.md §3.1 — "Tandai Check-in/out" dibangun Tahap 9
        // (dipakai ulang PERSIS sama dengan aksi di tabel index). "Kirim
        // Ulang Notifikasi"/"Lihat Detail Pembayaran Xendit" TETAP ditunda
        // ke iterasi panel admin berikutnya, bukan lupa.
        return BookingsTable::actions();
    }
}
