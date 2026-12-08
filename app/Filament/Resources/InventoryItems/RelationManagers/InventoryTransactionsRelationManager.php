<?php

namespace App\Filament\Resources\InventoryItems\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

// Riwayat transaksi — MURNI baca. Satu-satunya cara menambah baris di sini
// adalah aksi "Catat Transaksi" (InventoryItemsTable::actions()), yang
// memanggil App\Services\InventoryService supaya current_stock ikut
// konsisten ter-update — bukan lewat Create/Edit relation manager biasa.
class InventoryTransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static ?string $title = 'Riwayat Transaksi';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('d M Y'),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'in' => 'Masuk',
                        'out' => 'Keluar',
                        'adjustment' => 'Koreksi',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        'adjustment' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('qty')->label('Jumlah'),
                TextColumn::make('note')->label('Catatan')->placeholder('-')->limit(60),
                TextColumn::make('recordedBy.name')->label('Dicatat oleh'),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public function canCreate(): bool
    {
        return false;
    }

    public function canEdit($record): bool
    {
        return false;
    }

    public function canDelete($record): bool
    {
        return false;
    }
}
