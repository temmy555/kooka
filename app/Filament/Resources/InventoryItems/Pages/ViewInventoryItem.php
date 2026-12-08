<?php

namespace App\Filament\Resources\InventoryItems\Pages;

use App\Filament\Resources\InventoryItems\InventoryItemResource;
use App\Filament\Resources\InventoryItems\Tables\InventoryItemsTable;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInventoryItem extends ViewRecord
{
    protected static string $resource = InventoryItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            // Dipakai ulang persis sama dengan aksi di tabel index, pola sama
            // seperti CancellationRequestsTable::actions()/RefundsTable::actions().
            ...InventoryItemsTable::actions(),
        ];
    }
}
