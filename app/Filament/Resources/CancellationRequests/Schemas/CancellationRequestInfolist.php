<?php

namespace App\Filament\Resources\CancellationRequests\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CancellationRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Booking')
                ->columns(3)
                ->schema([
                    TextEntry::make('booking.code')->label('Kode Booking')->weight('bold'),
                    TextEntry::make('booking.guest_name')->label('Nama Tamu'),
                    TextEntry::make('booking.total_idr')->label('Total Booking')->money('IDR'),
                ]),

            Section::make('Permintaan Pembatalan')
                ->columns(2)
                ->schema([
                    TextEntry::make('reason')->label('Alasan (dari tamu)')->columnSpanFull(),
                    TextEntry::make('requested_at')->label('Diajukan pada')->dateTime('d M Y H:i'),
                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'pending' => 'warning',
                            'approved' => 'success',
                            'rejected' => 'danger',
                            default => 'gray',
                        }),
                ]),

            Section::make('Keputusan Admin')
                ->columns(2)
                ->visible(fn ($record) => $record->status !== 'pending')
                ->schema([
                    TextEntry::make('admin_note')->label('Catatan Admin')->placeholder('-')->columnSpanFull(),
                    TextEntry::make('resolvedBy.name')->label('Diputuskan oleh')->placeholder('-'),
                    TextEntry::make('resolved_at')->label('Diputuskan pada')->dateTime('d M Y H:i')->placeholder('-'),
                ]),

            Section::make('Refund')
                ->columns(2)
                ->visible(fn ($record) => $record->refund !== null)
                ->schema([
                    TextEntry::make('refund.amount_idr')->label('Jumlah')->money('IDR'),
                    TextEntry::make('refund.method')->label('Metode')->badge(),
                    TextEntry::make('refund.status')->label('Status')->badge()
                        ->color(fn (?string $state): string => match ($state) {
                            'completed' => 'success',
                            'failed' => 'danger',
                            'processing' => 'info',
                            default => 'gray',
                        }),
                    TextEntry::make('refund.xendit_refund_id')->label('Xendit Refund ID')->placeholder('-')->copyable(),
                ]),
        ]);
    }
}
