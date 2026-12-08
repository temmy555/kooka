<?php

namespace App\Filament\Resources\CancellationRequests;

use App\Filament\Resources\CancellationRequests\Pages\ListCancellationRequests;
use App\Filament\Resources\CancellationRequests\Pages\ViewCancellationRequest;
use App\Filament\Resources\CancellationRequests\Schemas\CancellationRequestInfolist;
use App\Filament\Resources\CancellationRequests\Tables\CancellationRequestsTable;
use App\Models\CancellationRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

// ADMIN-PANEL.md §2/§3.2 — "Permintaan Pembatalan", antrean kerja TERPISAH
// dari Bookings (bukan relation manager di sana). Resource murni baca +
// aksi Setujui/Tolak (CancellationRequestsTable) — SENGAJA tidak ada Create
// (baris hanya lahir dari POST /api/v1/bookings/{code}/cancel-request, tamu)
// maupun Edit langsung (status hanya berubah lewat CancellationService,
// bukan form edit bebas). Akses "hanya Owner" (§1.2/§3.2) diatur lewat
// permission Filament Shield yang di-assign ke role, BUKAN dihardcode di
// sini — konsisten dengan resource lain di proyek ini. Perlu jalankan ulang
// `php artisan shield:generate --all` di lingkungan lokal setelah resource
// ini ada supaya permission barunya ikut terdaftar.
class CancellationRequestResource extends Resource
{
    protected static ?string $model = CancellationRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static string|UnitEnum|null $navigationGroup = 'Pemesanan';

    protected static ?string $navigationLabel = 'Permintaan Pembatalan';

    protected static ?string $modelLabel = 'Permintaan Pembatalan';

    protected static ?string $pluralModelLabel = 'Permintaan Pembatalan';

    public static function infolist(Schema $schema): Schema
    {
        return CancellationRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CancellationRequestsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCancellationRequests::route('/'),
            'view' => ViewCancellationRequest::route('/{record}'),
        ];
    }
}
