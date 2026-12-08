<?php

namespace App\Filament\Resources\Bookings\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

// Halaman View — resource ini murni baca (BookingResource::canCreate() false,
// tidak ada EditRecord page), jadi infolist bukan form yang di-disable.
class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Booking')
                ->columns(3)
                ->schema([
                    TextEntry::make('code')->label('Kode Booking')->weight('bold'),
                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'hold', 'cancel_requested' => 'warning',
                            'paid', 'confirmed' => 'success',
                            'checked_in' => 'primary',
                            'expired', 'cancelled' => 'danger',
                            default => 'gray',
                        }),
                    TextEntry::make('created_at')->label('Dibuat pada')->dateTime('d M Y H:i'),
                ]),

            Section::make('Tamu')
                ->columns(3)
                ->schema([
                    TextEntry::make('guest_name')->label('Nama'),
                    TextEntry::make('guest_email')->label('Email'),
                    TextEntry::make('guest_phone')->label('Telepon'),
                    TextEntry::make('guest_country')->label('Negara Asal')->placeholder('-'),
                    TextEntry::make('note')->label('Catatan')->placeholder('-')->columnSpan(2),
                ]),

            Section::make('Pembayaran')
                ->columns(3)
                ->schema([
                    TextEntry::make('subtotal_idr')->label('Subtotal')->money('IDR'),
                    TextEntry::make('tax_idr')->label('Pajak (11%)')->money('IDR'),
                    TextEntry::make('total_idr')->label('Total')->money('IDR')->weight('bold'),
                    TextEntry::make('display_total')
                        ->label('Estimasi Mata Uang Tamu')
                        ->formatStateUsing(fn ($state, $record) => $state && $record->display_currency ? "≈ {$state} {$record->display_currency}" : '-'),
                    TextEntry::make('payment_method')->label('Metode Bayar')->placeholder('-'),
                    TextEntry::make('xendit_invoice_id')->label('Xendit Invoice ID')->placeholder('-')->copyable(),
                    TextEntry::make('invoice_expires_at')->label('Hold Berlaku Sampai')->dateTime('d M Y H:i')->placeholder('-'),
                    TextEntry::make('paid_at')->label('Dibayar pada')->dateTime('d M Y H:i')->placeholder('-'),
                ]),
        ]);
    }
}
