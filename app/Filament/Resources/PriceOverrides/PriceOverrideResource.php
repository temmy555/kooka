<?php

namespace App\Filament\Resources\PriceOverrides;

use App\Filament\Resources\PriceOverrides\Pages\CreatePriceOverride;
use App\Filament\Resources\PriceOverrides\Pages\EditPriceOverride;
use App\Filament\Resources\PriceOverrides\Pages\ListPriceOverrides;
use App\Filament\Resources\PriceOverrides\Schemas\PriceOverrideForm;
use App\Filament\Resources\PriceOverrides\Tables\PriceOverridesTable;
use App\Models\PriceOverride;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

// ADMIN-PANEL.md §3.6 — "Diskon & Harga Musiman" (price_overrides, ERD.md
// §2). Nav group SAMA dengan Rooms/Services/MenuItems ("Katalog & Harga")
// karena ini bagian dari pengaturan harga katalog, bukan modul terpisah.
class PriceOverrideResource extends Resource
{
    protected static ?string $model = PriceOverride::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog & Harga';

    protected static ?string $navigationLabel = 'Diskon & Harga Musiman';

    protected static ?string $modelLabel = 'Diskon/Harga Musiman';

    protected static ?string $pluralModelLabel = 'Diskon & Harga Musiman';

    public static function form(Schema $schema): Schema
    {
        return PriceOverrideForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PriceOverridesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPriceOverrides::route('/'),
            'create' => CreatePriceOverride::route('/create'),
            'edit' => EditPriceOverride::route('/{record}/edit'),
        ];
    }
}
