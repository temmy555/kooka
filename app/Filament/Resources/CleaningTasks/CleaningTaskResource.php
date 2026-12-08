<?php

namespace App\Filament\Resources\CleaningTasks;

use App\Filament\Resources\CleaningTasks\Pages\CreateCleaningTask;
use App\Filament\Resources\CleaningTasks\Pages\EditCleaningTask;
use App\Filament\Resources\CleaningTasks\Pages\ListCleaningTasks;
use App\Filament\Resources\CleaningTasks\Schemas\CleaningTaskForm;
use App\Filament\Resources\CleaningTasks\Tables\CleaningTasksTable;
use App\Models\CleaningTask;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

// ADMIN-PANEL.md §3.5 / §1.2 — "Jadwal Cleaning". Akses Owner (penuh),
// Front Desk (lihat/buat tugas manual), Cleaning Staff (lihat + tandai
// selesai) diatur lewat permission Filament Shield, BUKAN hardcode di sini
// (pola sama seperti resource Tahap 7/10) — jalankan `shield:generate --all`
// lalu assign permission per role lewat panel Shield.
class CleaningTaskResource extends Resource
{
    protected static ?string $model = CleaningTask::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Housekeeping';

    protected static ?string $navigationLabel = 'Jadwal Cleaning';

    protected static ?string $modelLabel = 'Tugas Cleaning';

    protected static ?string $pluralModelLabel = 'Jadwal Cleaning';

    public static function form(Schema $schema): Schema
    {
        return CleaningTaskForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CleaningTasksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCleaningTasks::route('/'),
            'create' => CreateCleaningTask::route('/create'),
            'edit' => EditCleaningTask::route('/{record}/edit'),
        ];
    }
}
