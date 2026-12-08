<?php

namespace App\Filament\Resources\Refunds\Tables;

use App\Models\Refund;
use App\Services\CancellationService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

// ADMIN-PANEL.md §3.3 — kolom & aksi "Tandai Sudah Ditransfer". Sama seperti
// CancellationRequestsTable, `actions()` dipisah supaya bisa dipakai ulang di
// halaman View.
class RefundsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('booking'))
            ->defaultSort('initiated_at', 'desc')
            ->columns([
                TextColumn::make('booking.code')->label('Kode Booking')->searchable()->weight('bold'),
                TextColumn::make('amount_idr')->label('Jumlah')->money('IDR'),
                TextColumn::make('method')
                    ->label('Metode')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'auto_card' ? 'Otomatis (Kartu)' : 'Transfer Manual'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'processing' => 'info',
                        'completed' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('initiated_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('method')->options([
                    'auto_card' => 'Otomatis (Kartu)',
                    'manual_transfer' => 'Transfer Manual',
                ]),
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'processing' => 'Processing',
                    'completed' => 'Completed',
                    'failed' => 'Failed',
                ]),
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
            // ADMIN-PANEL.md §3.3 — transfer uangnya SENDIRI dilakukan admin
            // di luar sistem (aplikasi bank/e-wallet mereka); aksi ini HANYA
            // mencatat bukti transfer yang sudah dilakukan, tidak pernah
            // mengeksekusi transfer apa pun.
            Action::make('markManualTransferCompleted')
                ->label('Tandai Sudah Ditransfer')
                ->color('success')
                ->visible(fn (Refund $record): bool => $record->method === 'manual_transfer' && $record->status !== 'completed')
                ->requiresConfirmation()
                ->modalDescription('Pastikan transfer manual SUDAH benar-benar dilakukan lewat aplikasi bank/e-wallet Anda sebelum menandai ini — aksi ini hanya mencatat, tidak mengirim uang.')
                ->schema([
                    FileUpload::make('proof_file')
                        ->label('Bukti Transfer')
                        ->required()
                        ->directory('refunds/proof')
                        ->image(),
                ])
                ->action(function (Refund $record, array $data, CancellationService $cancellations) {
                    $cancellations->markManualTransferCompleted($record, $data['proof_file']);

                    Notification::make()->title('Refund ditandai selesai')->success()->send();
                }),
        ];
    }
}
