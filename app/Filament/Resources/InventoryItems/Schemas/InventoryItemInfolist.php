<?php

namespace App\Filament\Resources\InventoryItems\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InventoryItemInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Barang Inventory')
                ->columns(3)
                ->schema([
                    TextEntry::make('name')->label('Nama Barang')->weight('bold'),
                    TextEntry::make('category')->label('Kategori')->placeholder('-'),
                    TextEntry::make('active')->label('Status')->badge()
                        ->formatStateUsing(fn (bool $state) => $state ? 'Aktif' : 'Nonaktif')
                        ->color(fn (bool $state) => $state ? 'success' : 'gray'),
                    TextEntry::make('current_stock')->label('Stok Saat Ini')
                        ->formatStateUsing(fn ($record) => rtrim(rtrim(number_format((float) $record->current_stock, 2), '0'), '.').' '.$record->unit),
                    TextEntry::make('min_threshold')->label('Ambang Stok Menipis')->placeholder('-')
                        ->formatStateUsing(fn (?string $state, $record) => $state === null ? null : rtrim(rtrim(number_format((float) $state, 2), '0'), '.').' '.$record->unit),
                ]),
        ]);
    }
}
