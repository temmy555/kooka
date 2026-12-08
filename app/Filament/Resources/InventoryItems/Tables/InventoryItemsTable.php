<?php

namespace App\Filament\Resources\InventoryItems\Tables;

use App\Exceptions\InsufficientStockException;
use App\Models\Admin;
use App\Models\InventoryItem;
use App\Services\InventoryService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class InventoryItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama Barang')->searchable()->sortable()
                    ->description(fn (InventoryItem $record) => $record->category),
                TextColumn::make('current_stock')
                    ->label('Stok Saat Ini')
                    ->formatStateUsing(fn (InventoryItem $record) => rtrim(rtrim(number_format((float) $record->current_stock, 2), '0'), '.').' '.$record->unit)
                    ->badge()
                    // ADMIN-PANEL.md §3.8 — indikator VISUAL "stok menipis",
                    // bukan alert otomatis. Merah kalau <= min_threshold.
                    ->color(fn (InventoryItem $record) => $record->isLowStock() ? 'danger' : 'success'),
                IconColumn::make('active')->label('Aktif')->boolean(),
                TextColumn::make('updated_at')->label('Diubah')->dateTime('d M Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('active')->label('Status aktif'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ...self::actions(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** @return array<int, Action> */
    public static function actions(): array
    {
        return [
            Action::make('recordTransaction')
                ->label('Catat Transaksi')
                ->color('gray')
                ->schema([
                    Select::make('type')
                        ->label('Tipe')
                        ->options([
                            'in' => 'Masuk (+ jumlah)',
                            'out' => 'Keluar (- jumlah)',
                            'adjustment' => 'Koreksi Stok Opname (angka stok TERBARU)',
                        ])
                        ->required()
                        ->live(),
                    TextInput::make('qty')
                        ->label('Jumlah')
                        ->helperText(fn (Get $get) => $get('type') === 'adjustment'
                            ? 'Masukkan ANGKA STOK TERBARU hasil hitung fisik (bukan selisih).'
                            : 'Masukkan selisih jumlah (positif) yang masuk/keluar.')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                    DatePicker::make('date')->label('Tanggal')->required()->default(now()),
                    TextInput::make('note')->label('Catatan (opsional)')->maxLength(255),
                ])
                ->action(function (InventoryItem $record, array $data, InventoryService $inventory) {
                    /** @var Admin $admin */
                    $admin = auth()->user();

                    try {
                        $inventory->recordTransaction(
                            $record,
                            $data['type'],
                            (float) $data['qty'],
                            $data['date'],
                            $admin,
                            $data['note'] ?? null,
                        );

                        Notification::make()->title('Transaksi tercatat')->success()->send();
                    } catch (InsufficientStockException $e) {
                        Notification::make()->title('Gagal mencatat transaksi')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
