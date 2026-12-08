<?php

namespace App\Filament\Resources\Blocks\Pages;

use App\Filament\Resources\Blocks\BlockResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateBlock extends CreateRecord
{
    protected static string $resource = BlockResource::class;

    // `created_by` bukan field yang diisi admin di form — otomatis diambil
    // dari admin yang sedang login (blocks.created_by, ERD.md/AVAILABILITY.md §3).
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = Auth::guard('admin')->id();

        return $data;
    }
}
