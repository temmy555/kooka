<?php

namespace App\Filament\Resources\CancellationRequests\Pages;

use App\Filament\Resources\CancellationRequests\CancellationRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListCancellationRequests extends ListRecords
{
    protected static string $resource = CancellationRequestResource::class;

    protected function getHeaderActions(): array
    {
        // Sengaja kosong — tidak ada CreateAction (baris hanya lahir dari
        // permintaan tamu lewat API, lihat komentar di Resource).
        return [];
    }
}
