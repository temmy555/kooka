<?php

namespace App\Filament\Resources\PriceOverrides\Pages;

use App\Filament\Resources\PriceOverrides\PriceOverrideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPriceOverrides extends ListRecords
{
    protected static string $resource = PriceOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
