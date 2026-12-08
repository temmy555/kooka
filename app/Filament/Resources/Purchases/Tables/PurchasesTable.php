<?php

namespace App\Filament\Resources\Purchases\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PurchasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['recordedBy', 'inventoryItem']))
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('item_name')->label('Nama Barang')->searchable()->sortable(),
                TextColumn::make('supplier')->label('Supplier')->searchable()->placeholder('—'),
                TextColumn::make('qty')->label('Jumlah')->suffix(fn ($record) => ' '.$record->unit),
                TextColumn::make('unit_cost_idr')->label('Harga Satuan')->money('IDR'),
                TextColumn::make('total_idr')->label('Total')->money('IDR')->sortable(),
                TextColumn::make('inventoryItem.name')->label('Tag Inventory')->placeholder('—'),
                TextColumn::make('recordedBy.name')->label('Dicatat oleh'),
            ])
            ->filters([
                SelectFilter::make('inventory_item_id')
                    ->label('Tag Inventory')
                    ->relationship('inventoryItem', 'name'),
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
