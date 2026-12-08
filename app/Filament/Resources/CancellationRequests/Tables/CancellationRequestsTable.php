<?php

namespace App\Filament\Resources\CancellationRequests\Tables;

use App\Exceptions\CancellationRequestException;
use App\Models\Admin;
use App\Models\CancellationRequest;
use App\Services\CancellationService;
use App\Support\RefundPolicy;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

// ADMIN-PANEL.md §3.2 — kolom & aksi Setujui/Tolak. `actions()` static
// dipisah dari `configure()` supaya bisa dipakai ULANG persis sama di
// halaman View (ViewCancellationRequest), bukan didefinisikan dua kali.
class CancellationRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('booking'))
            ->defaultSort('requested_at', 'desc')
            ->columns([
                TextColumn::make('booking.code')->label('Kode Booking')->searchable()->weight('bold'),
                TextColumn::make('booking.guest_name')->label('Tamu')->searchable(),
                TextColumn::make('reason')->label('Alasan')->limit(60)->wrap(),
                TextColumn::make('requested_at')->label('Diajukan')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('days_to_checkin')
                    ->label('Jarak ke Check-in')
                    ->state(function (CancellationRequest $record) {
                        $checkin = $record->booking->items
                            ->pluck('schedule_json.checkin')
                            ->filter()
                            ->sort()
                            ->first();

                        if (! $checkin) {
                            return null;
                        }

                        $days = (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($checkin)->startOfDay(), false);

                        return $days >= 0 ? "H-{$days}" : 'Sudah lewat';
                    })
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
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
            Action::make('approve')
                ->label('Setujui')
                ->color('success')
                ->visible(fn (CancellationRequest $record): bool => $record->status === 'pending')
                ->requiresConfirmation()
                ->modalDescription('Booking akan dibatalkan, inventaris dilepas, dan refund akan dibuat/dieksekusi sesuai metode bayar asal.')
                ->schema([
                    // Pre-diisi dari RefundPolicy (default SEMENTARA, PRD.md §12
                    // poin 1 masih terbuka) tapi tetap bisa diubah manual oleh
                    // admin (mis. goodwill refund penuh walau lewat jendela waktu).
                    TextInput::make('amount_idr')
                        ->label('Jumlah Refund (Rp)')
                        ->helperText('Dihitung otomatis dari kebijakan sementara berdasarkan H- pengajuan ke check-in. Bisa diubah manual bila perlu.')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(0)
                        ->required()
                        ->default(fn (CancellationRequest $record): int => RefundPolicy::amountFor($record)),
                    Textarea::make('admin_note')->label('Catatan (opsional)')->rows(3),
                ])
                ->action(function (CancellationRequest $record, array $data, CancellationService $cancellations) {
                    /** @var Admin $admin */
                    $admin = auth()->user();

                    try {
                        $refund = $cancellations->approve(
                            $record,
                            $admin,
                            $data['admin_note'] ?? null,
                            (int) $data['amount_idr'],
                        );

                        Notification::make()
                            ->title('Pembatalan disetujui')
                            ->body("Refund ({$refund->method}) berstatus '{$refund->status}'.")
                            ->success()
                            ->send();
                    } catch (CancellationRequestException $e) {
                        Notification::make()->title('Gagal menyetujui')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('reject')
                ->label('Tolak')
                ->color('danger')
                ->visible(fn (CancellationRequest $record): bool => $record->status === 'pending')
                ->requiresConfirmation()
                ->schema([
                    Textarea::make('admin_note')->label('Alasan penolakan')->required()->rows(3),
                ])
                ->action(function (CancellationRequest $record, array $data, CancellationService $cancellations) {
                    /** @var Admin $admin */
                    $admin = auth()->user();

                    try {
                        $cancellations->reject($record, $admin, $data['admin_note']);
                        Notification::make()->title('Permintaan pembatalan ditolak')->success()->send();
                    } catch (CancellationRequestException $e) {
                        Notification::make()->title('Gagal menolak')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
