<?php

namespace App\Filament\Resources\Bookings;

use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\Bookings\RelationManagers\BookingItemsRelationManager;
use App\Filament\Resources\Bookings\Schemas\BookingInfolist;
use App\Filament\Resources\Bookings\Tables\BookingsTable;
use App\Models\Booking;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

// ADMIN-PANEL.md §3.1 — Tahap 5 dibangun sebagai "read + status badge +
// relation manager booking_items"; Tahap 9 menambah aksi "Tandai Check-in"/
// "Tandai Check-out" (BookingsTable::actions(), dipakai ulang di ViewBooking).
// "Kirim Ulang Notifikasi"/"Lihat Detail Pembayaran Xendit" TETAP ditunda ke
// iterasi panel admin berikutnya — bukan lupa, lihat IMPLEMENTATION-PLAN.md.
// TIDAK ada Create/Edit page sama sekali: booking hanya lahir lewat
// POST /api/v1/bookings (tamu), dan status `paid` HANYA boleh berubah lewat
// webhook Xendit (BOOKING-FLOW.md §4.3) — admin tidak pernah boleh
// "Tandai Lunas" manual, jadi resource ini murni baca + transisi status
// check-in/out (yang TIDAK memengaruhi pembayaran).
class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Pemesanan';

    protected static ?string $navigationLabel = 'Bookings';

    protected static ?string $modelLabel = 'Booking';

    protected static ?string $pluralModelLabel = 'Bookings';

    public static function infolist(Schema $schema): Schema
    {
        return BookingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BookingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            BookingItemsRelationManager::class,
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookings::route('/'),
            'view' => ViewBooking::route('/{record}'),
        ];
    }
}
