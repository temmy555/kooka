<?php

namespace App\Filament\Resources\Bookings\RelationManagers;

use App\Models\BookingItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

// ADMIN-PANEL.md §3.1 — relation manager booking_items. Murni baca: baris
// ini adalah SNAPSHOT harga/jadwal saat booking dibuat (ERD.md prinsip #1),
// tidak pernah diedit/dihapus manual lewat panel admin.
class BookingItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Item Booking';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('bookable_type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'room' ? 'Kamar' : 'Layanan'),
                TextColumn::make('bookable')
                    ->label('Item')
                    // Panggil sebagai method (bookable()), BUKAN akses properti
                    // (->bookable) — akses properti lewat Eloquent memicu magic
                    // __get() yang mengira SETIAP method tanpa argumen dengan
                    // nama cocok kolom adalah relasi Eloquent, lalu memvalidasi
                    // return value-nya harus instanceof Relation. bookable()
                    // sengaja BUKAN relasi (ERD.md prinsip #4, lihat model),
                    // jadi Eloquent melempar LogicException kalau diakses
                    // sebagai properti.
                    ->state(fn (BookingItem $record) => $record->bookable()?->name_id ?? "#{$record->bookable_id}"),
                TextColumn::make('schedule')
                    ->label('Jadwal')
                    ->state(function (BookingItem $record) {
                        $s = $record->schedule_json;

                        return $record->bookable_type === 'room'
                            ? "{$s['checkin']} s/d {$s['checkout']}"
                            : ($s['date'] ?? '-').(! empty($s['time']) ? " {$s['time']}" : '');
                    }),
                TextColumn::make('qty')->label('Qty'),
                TextColumn::make('price_idr')->label('Harga/unit')->money('IDR'),
                TextColumn::make('subtotal_idr')->label('Subtotal')->money('IDR'),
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
