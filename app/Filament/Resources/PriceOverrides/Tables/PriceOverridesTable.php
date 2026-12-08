<?php

namespace App\Filament\Resources\PriceOverrides\Tables;

use App\Models\PriceOverride;
use App\Models\Room;
use App\Models\Service;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PriceOverridesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('priority', 'desc')
            ->columns([
                TextColumn::make('label')->label('Label')->searchable(),
                TextColumn::make('bookable_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'room' ? 'Kamar' : 'Layanan'),
                TextColumn::make('bookable_name')
                    ->label('Kamar/Layanan')
                    ->state(fn (PriceOverride $record): string => match ($record->bookable_type) {
                        'room' => Room::find($record->bookable_id)?->name_id ?? "#{$record->bookable_id}",
                        'service' => Service::find($record->bookable_id)?->name_id ?? "#{$record->bookable_id}",
                        default => "#{$record->bookable_id}",
                    }),
                TextColumn::make('override_price_idr')->label('Harga Override')->money('IDR')->sortable(),
                TextColumn::make('date_start')->label('Mulai')->date('d M Y')->placeholder('Sejak sekarang')->sortable(),
                TextColumn::make('date_end')->label('Sampai')->date('d M Y')->placeholder('Tanpa batas')->sortable(),
                IconColumn::make('show_strikethrough')->label('Coret')->boolean(),
                TextColumn::make('priority')->label('Prioritas')->sortable(),
                IconColumn::make('active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('bookable_type')
                    ->label('Jenis Item')
                    ->options(['room' => 'Kamar', 'service' => 'Layanan']),
                TernaryFilter::make('active')->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
