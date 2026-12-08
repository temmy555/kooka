<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

    // `recorded_by` bukan field yang diisi admin di form — otomatis diambil
    // dari admin yang sedang login (ERD.md §5), pola sama seperti CreateBlock.
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] = Auth::guard('admin')->id();

        return $data;
    }
}
