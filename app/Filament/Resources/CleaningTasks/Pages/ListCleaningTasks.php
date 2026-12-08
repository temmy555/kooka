<?php

namespace App\Filament\Resources\CleaningTasks\Pages;

use App\Filament\Resources\CleaningTasks\CleaningTaskResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCleaningTasks extends ListRecords
{
    protected static string $resource = CleaningTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // ADMIN-PANEL.md §3.5 "Buat Tugas Manual".
            CreateAction::make()->label('Buat Tugas Manual'),
        ];
    }
}
