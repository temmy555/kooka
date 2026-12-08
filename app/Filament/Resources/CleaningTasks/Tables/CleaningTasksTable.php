<?php

namespace App\Filament\Resources\CleaningTasks\Tables;

use App\Models\Admin;
use App\Models\CleaningTask;
use App\Services\CleaningTaskService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * ADMIN-PANEL.md §3.5 — kolom & aksi "Tandai Selesai". `actions()` dipisah
 * dari `configure()` supaya bisa dipakai ulang di halaman View kalau nanti
 * dibutuhkan (pola sama seperti CancellationRequestsTable/InventoryItemsTable).
 */
class CleaningTasksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['roomType', 'completedBy']))
            ->defaultSort('due_date', 'asc')
            ->columns([
                TextColumn::make('roomType.name_id')->label('Tipe Kamar')->searchable(),
                TextColumn::make('due_date')->label('Jatuh Tempo')->date('d M Y')->sortable(),
                TextColumn::make('trigger_source')
                    ->label('Sumber')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'checkout' => 'Checkout',
                        'manual' => 'Manual',
                        'recurring' => 'Rutin',
                        default => $state,
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'done' ? 'success' : 'warning'),
                TextColumn::make('completedBy.name')->label('Diselesaikan oleh')->placeholder('-'),
                TextColumn::make('notes')->label('Catatan')->limit(40)->placeholder('-')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'done' => 'Selesai',
                ]),
                SelectFilter::make('trigger_source')->options([
                    'checkout' => 'Checkout',
                    'manual' => 'Manual',
                    'recurring' => 'Rutin/Berulang',
                ]),
            ])
            ->recordActions([
                ...self::actions(),
                EditAction::make(),
            ]);
    }

    /** @return array<int, Action> */
    public static function actions(): array
    {
        return [
            Action::make('markDone')
                ->label('Tandai Selesai')
                ->color('success')
                ->visible(fn (CleaningTask $record): bool => $record->isPending())
                ->requiresConfirmation()
                ->schema([
                    Textarea::make('notes')->label('Catatan (opsional)')->rows(3),
                ])
                ->action(function (CleaningTask $record, array $data, CleaningTaskService $cleaningTasks) {
                    /** @var Admin $admin */
                    $admin = auth()->user();

                    $cleaningTasks->markDone($record, $admin, $data['notes'] ?? null);

                    Notification::make()->title('Tugas cleaning ditandai selesai')->success()->send();
                }),
        ];
    }
}
