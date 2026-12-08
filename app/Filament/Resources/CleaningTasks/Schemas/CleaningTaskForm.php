<?php

namespace App\Filament\Resources\CleaningTasks\Schemas;

use App\Models\CleaningTask;
use App\Models\Room;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

/**
 * ADMIN-PANEL.md §3.5 "Buat Tugas Manual" — form ini HANYA untuk tugas
 * `manual`/`recurring` (cleaning rutin di luar siklus checkout). Tugas
 * `trigger_source = checkout` selalu dibuat OTOMATIS oleh
 * App\Services\CleaningTaskService::createForCheckout(), tidak pernah lewat
 * form ini — makanya opsi `checkout` TIDAK ada di Select trigger_source, dan
 * `room_type_id`/`trigger_source` dikunci (disabled+tidak ikut submit) kalau
 * record yang sedang diedit ternyata task checkout (dibuat sistem).
 */
class CleaningTaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('room_type_id')
                    ->label('Tipe Kamar')
                    ->options(fn () => Room::query()->pluck('name_id', 'id')->all())
                    ->searchable()
                    ->required()
                    ->disabled(fn (?CleaningTask $record): bool => $record?->trigger_source === 'checkout')
                    ->dehydrated(fn (?CleaningTask $record): bool => $record?->trigger_source !== 'checkout'),
                Select::make('trigger_source')
                    ->label('Sumber')
                    ->options([
                        'manual' => 'Manual',
                        'recurring' => 'Rutin/Berulang',
                    ])
                    ->default('manual')
                    ->required()
                    ->helperText('Tugas dari checkout dibuat otomatis oleh sistem, bukan lewat form ini.')
                    ->disabled(fn (?CleaningTask $record): bool => $record?->trigger_source === 'checkout')
                    ->dehydrated(fn (?CleaningTask $record): bool => $record?->trigger_source !== 'checkout'),
                DatePicker::make('due_date')
                    ->label('Tanggal Jatuh Tempo')
                    ->native(false)
                    ->required(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
