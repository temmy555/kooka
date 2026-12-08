<?php

namespace App\Filament\Resources\Expenses\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

// ADMIN-PANEL.md §3.8 — form sederhana: kategori, deskripsi, jumlah,
// tanggal, upload bukti.
class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pengeluaran')
                    ->columns(2)
                    ->components([
                        TextInput::make('category')
                            ->label('Kategori')
                            ->helperText('Mis. Listrik, Gaji, Maintenance.')
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('date')
                            ->label('Tanggal')
                            ->required()
                            ->default(now()),
                        TextInput::make('description')
                            ->label('Deskripsi')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('amount_idr')
                            ->label('Jumlah')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->minValue(0),
                        FileUpload::make('proof_file')
                            ->label('Bukti (opsional)')
                            ->directory('expenses/proof')
                            ->image(),
                    ]),
            ]);
    }
}
