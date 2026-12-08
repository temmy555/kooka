<?php

namespace App\Filament\Resources\CancellationRequests\Pages;

use App\Filament\Resources\CancellationRequests\CancellationRequestResource;
use App\Filament\Resources\CancellationRequests\Tables\CancellationRequestsTable;
use Filament\Resources\Pages\ViewRecord;

class ViewCancellationRequest extends ViewRecord
{
    protected static string $resource = CancellationRequestResource::class;

    protected function getHeaderActions(): array
    {
        // Reuse aksi yang sama persis dengan baris tabel (Setujui/Tolak) —
        // supaya admin bisa memutuskan langsung dari halaman detail, bukan
        // cuma dari daftar.
        return CancellationRequestsTable::actions();
    }
}
