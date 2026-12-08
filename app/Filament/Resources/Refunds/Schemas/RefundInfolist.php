<?php

namespace App\Filament\Resources\Refunds\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RefundInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Refund')
                ->columns(3)
                ->schema([
                    TextEntry::make('booking.code')->label('Kode Booking')->weight('bold'),
                    TextEntry::make('amount_idr')->label('Jumlah')->money('IDR'),
                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'pending' => 'warning',
                            'processing' => 'info',
                            'completed' => 'success',
                            'failed' => 'danger',
                            default => 'gray',
                        }),
                    TextEntry::make('method')
                        ->label('Metode')
                        ->formatStateUsing(fn (string $state) => $state === 'auto_card' ? 'Otomatis (Kartu)' : 'Transfer Manual'),
                    TextEntry::make('xendit_refund_id')->label('Xendit Refund ID')->placeholder('-')->copyable(),
                    TextEntry::make('initiatedBy.name')->label('Dibuat oleh'),
                    TextEntry::make('initiated_at')->label('Dibuat pada')->dateTime('d M Y H:i'),
                    TextEntry::make('completed_at')->label('Selesai pada')->dateTime('d M Y H:i')->placeholder('-'),
                    TextEntry::make('note')->label('Catatan')->placeholder('-')->columnSpanFull(),
                ]),

            Section::make('Bukti Transfer Manual')
                ->visible(fn ($record) => $record->method === 'manual_transfer' && $record->proof_file)
                ->schema([
                    ImageEntry::make('proof_file')->label('Bukti Transfer')->disk('public'),
                ]),
        ]);
    }
}
