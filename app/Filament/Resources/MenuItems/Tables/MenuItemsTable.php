<?php

namespace App\Filament\Resources\MenuItems\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label(''),
                TextColumn::make('name_id')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->sortable(),
                TextColumn::make('price_idr')
                    ->label('Harga')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('tags')
                    ->label('Tag')
                    ->badge()
                    ->separator(','),
                IconColumn::make('active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('category')
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(fn () => \App\Models\MenuItem::query()
                        ->distinct()
                        ->pluck('category', 'category')
                        ->toArray()),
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
