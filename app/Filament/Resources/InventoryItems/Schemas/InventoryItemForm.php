<?php

namespace App\Filament\Resources\InventoryItems\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

// ADMIN-PANEL.md §3.8 — data dasar barang. `current_stock` SENGAJA tidak
// bisa diedit langsung di sini (disabled + tidak dehydrate) — satu-satunya
// jalur mengubahnya adalah aksi "Catat Masuk/Keluar/Koreksi"
// (App\Services\InventoryService), supaya selalu ada jejak transaksi.
class InventoryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Barang Inventory')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label('Nama Barang')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('unit')
                            ->label('Satuan')
                            ->helperText('Mis. pcs, kg, liter.')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('category')
                            ->label('Kategori (opsional)')
                            ->maxLength(255),
                        TextInput::make('min_threshold')
                            ->label('Ambang Stok Menipis (opsional)')
                            ->helperText('Kalau diisi, baris ini ditandai "stok menipis" di tabel saat current_stock <= angka ini. Indikator visual saja, bukan notifikasi otomatis.')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('current_stock')
                            ->label('Stok Saat Ini')
                            ->disabled()
                            ->dehydrated(false)
                            ->hiddenOn('create')
                            ->helperText('Hanya bisa diubah lewat aksi "Catat Transaksi" di tabel — bukan lewat form ini, supaya perubahan stok selalu tercatat sebagai transaksi.'),
                        Toggle::make('active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
            ]);
    }
}
