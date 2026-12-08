<?php

namespace App\Filament\Resources\PriceOverrides\Pages;

use App\Filament\Resources\PriceOverrides\PriceOverrideResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPriceOverride extends EditRecord
{
    protected static string $resource = PriceOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
