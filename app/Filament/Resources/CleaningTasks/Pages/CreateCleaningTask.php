<?php

namespace App\Filament\Resources\CleaningTasks\Pages;

use App\Filament\Resources\CleaningTasks\CleaningTaskResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCleaningTask extends CreateRecord
{
    protected static string $resource = CleaningTaskResource::class;
}
