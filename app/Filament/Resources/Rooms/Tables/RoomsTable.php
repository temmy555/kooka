<?php

namespace App\Filament\Resources\Rooms\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('images')
                    ->label('')
                    ->circular()
                    ->stacked()
                    ->limit(1),
                TextColumn::make('name_id')
                    ->label('Nama')
                    ->description(fn ($record) => $record->type)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price_idr')
                    ->label('Harga/malam')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('capacity')
                    ->label('Kapasitas')
                    ->suffix(' org')
                    ->sortable(),
                TextColumn::make('beds')
                    ->label('Bed')
                    ->sortable(),
                TextColumn::make('default_units')
                    ->label('Unit fisik')
                    ->suffix(' unit')
                    ->sortable(),
                IconColumn::make('active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Diubah')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name_id')
            ->filters([
                TernaryFilter::make('active')
                    ->label('Status aktif'),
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
