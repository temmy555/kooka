<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Exceptions\InvalidBookingStatusException;
use App\Models\Booking;
use App\Services\BookingService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

// ADMIN-PANEL.md §3.1 — kolom & filter Tahap 5 (read + status badge), plus
// aksi "Tandai Check-in"/"Tandai Check-out" (Tahap 9, sebelumnya ditunda —
// lihat komentar di BookingResource). `actions()` dipisah dari `configure()`
// supaya bisa dipakai ulang PERSIS sama di ViewBooking (pola sama seperti
// CancellationRequestsTable/InventoryItemsTable).
class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('items')->with('items'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->weight('bold'),
                TextColumn::make('guest_name')->label('Tamu')->searchable(),
                TextColumn::make('guest_country')->label('Negara')->placeholder('-')->toggleable(),
                TextColumn::make('items_count')->label('Item')->badge()->suffix(' item'),
                TextColumn::make('total_idr')->label('Total')->money('IDR')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'hold', 'cancel_requested' => 'warning',
                        'paid', 'confirmed' => 'success',
                        'checked_in' => 'primary',
                        'expired', 'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('nearest_checkin')
                    ->label('Check-in Terdekat')
                    ->state(function (Booking $record) {
                        $date = $record->items
                            ->pluck('schedule_json.checkin')
                            ->filter()
                            ->sort()
                            ->first();

                        return $date ? \Illuminate\Support\Carbon::parse($date) : null;
                    })
                    ->date('d M Y')
                    ->placeholder('-'),
                TextColumn::make('payment_method')->label('Metode Bayar')->placeholder('-')->toggleable(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'hold' => 'Hold',
                    'paid' => 'Paid',
                    'confirmed' => 'Confirmed',
                    'checked_in' => 'Checked-in',
                    'checked_out' => 'Checked-out',
                    'expired' => 'Expired',
                    'cancel_requested' => 'Cancel Requested',
                    'cancelled' => 'Cancelled',
                    'refunded' => 'Refunded',
                    'partially_refunded' => 'Partially Refunded',
                ]),
                SelectFilter::make('payment_method')->options(fn () => Booking::query()
                    ->whereNotNull('payment_method')
                    ->distinct()
                    ->pluck('payment_method', 'payment_method')
                    ->all()),
            ])
            ->recordActions([
                ViewAction::make(),
                ...self::actions(),
            ]);
    }

    /** @return array<int, Action> */
    public static function actions(): array
    {
        return [
            Action::make('checkIn')
                ->label('Tandai Check-in')
                ->color('primary')
                ->visible(fn (Booking $record): bool => $record->canCheckIn())
                ->requiresConfirmation()
                ->action(function (Booking $record, BookingService $bookings) {
                    try {
                        $bookings->markCheckedIn($record);
                        Notification::make()->title('Booking ditandai check-in')->success()->send();
                    } catch (InvalidBookingStatusException $e) {
                        Notification::make()->title('Gagal menandai check-in')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('checkOut')
                ->label('Tandai Check-out')
                ->color('success')
                ->visible(fn (Booking $record): bool => $record->canCheckOut())
                ->requiresConfirmation()
                ->modalDescription('Jadwal cleaning akan otomatis dibuat untuk tiap item kamar di booking ini.')
                ->action(function (Booking $record, BookingService $bookings) {
                    try {
                        $bookings->markCheckedOut($record);
                        Notification::make()->title('Booking ditandai check-out')->body('Jadwal cleaning otomatis dibuat.')->success()->send();
                    } catch (InvalidBookingStatusException $e) {
                        Notification::make()->title('Gagal menandai check-out')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
