<?php

namespace App\Filament\Resources\Purchases\Schemas;

use App\Models\InventoryItem;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

// ADMIN-PANEL.md §3.8 — nama barang, supplier, qty+satuan, harga satuan
// (total OTOMATIS dihitung, reaktif), tanggal, bukti, tag opsional ke
// Inventory. REVISI 6 Jul 2026: kalau di-tag ke Inventory Item, menyimpan
// Pembelian BARU sekarang OTOMATIS mencatat transaksi "Masuk" sejumlah qty
// (lihat CreatePurchase::afterCreate() + App\Services\InventoryService) —
// sebelumnya sengaja tidak (ERD.md §5, tier "pencatatan sederhana"), diubah
// atas permintaan user setelah didiskusikan. Edit/hapus Pembelian yang SUDAH
// tersimpan TIDAK menyesuaikan stok balik (lihat helper text di bawah) —
// itu tetap keputusan sadar, bukan kelalaian, supaya tidak perlu logic
// pembalikan transaksi yang lebih rumit untuk sekarang.
class PurchaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pembelian')
                    ->columns(2)
                    ->components([
                        TextInput::make('item_name')
                            ->label('Nama Barang')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('supplier')
                            ->label('Supplier (opsional)')
                            ->maxLength(255),
                        TextInput::make('qty')
                            ->label('Jumlah')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateTotal($get, $set)),
                        TextInput::make('unit')
                            ->label('Satuan')
                            ->helperText('Mis. pcs, kg, liter. Kalau di-tag ke Inventory, satuan ini HARUS sama dengan satuan item tsb.')
                            ->required()
                            ->maxLength(50)
                            ->live(onBlur: true)
                            ->rules([
                                fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                    $inventoryItemId = $get('inventory_item_id');
                                    if (! $inventoryItemId) {
                                        return;
                                    }

                                    $item = InventoryItem::find($inventoryItemId);
                                    if (! $item) {
                                        return;
                                    }

                                    if (trim(mb_strtolower($value)) !== trim(mb_strtolower($item->unit))) {
                                        $fail("Satuan harus \"{$item->unit}\" supaya cocok dengan item Inventory yang di-tag ({$item->name}).");
                                    }
                                },
                            ]),
                        TextInput::make('unit_cost_idr')
                            ->label('Harga Satuan')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateTotal($get, $set)),
                        TextInput::make('total_idr')
                            ->label('Total')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->minValue(0)
                            ->readOnly()
                            ->helperText('Otomatis: jumlah × harga satuan.'),
                        DatePicker::make('date')
                            ->label('Tanggal')
                            ->required()
                            ->default(now()),
                        Select::make('inventory_item_id')
                            ->label('Tag ke Inventory (opsional)')
                            ->helperText('Kalau dipilih, pembelian ini otomatis menambah stok item tsb sebesar Jumlah di atas (sekali, saat pertama kali disimpan). Edit/hapus pembelian yang sudah tersimpan TIDAK menyesuaikan stok balik — sesuaikan manual lewat Inventory kalau perlu.')
                            ->options(fn () => InventoryItem::query()->where('active', true)->pluck('name', 'id'))
                            ->searchable()
                            ->live(),
                        FileUpload::make('proof_file')
                            ->label('Bukti (opsional)')
                            ->directory('purchases/proof')
                            ->image(),
                    ]),
            ]);
    }

    private static function recalculateTotal(Get $get, Set $set): void
    {
        $qty = (float) ($get('qty') ?? 0);
        $unitCost = (float) ($get('unit_cost_idr') ?? 0);

        $set('total_idr', (int) round($qty * $unitCost));
    }
}
