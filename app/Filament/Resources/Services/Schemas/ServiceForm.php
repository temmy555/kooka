<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Filament\Forms\Components\CatalogFileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ServiceForm
{
    // Opsi unit sesuai AVAILABILITY.md §2 — menentukan model kapasitas yang
    // dipakai di service_capacity (per jam/hari/sesi).
    public static function unitOptions(): array
    {
        return [
            'night' => 'Per malam',
            'hour' => 'Per jam',
            'day' => 'Per hari',
            'session' => 'Per sesi',
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dasar')
                    ->columns(2)
                    ->components([
                        TextInput::make('name_id')
                            ->label('Nama (ID)')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('name_en')
                            ->label('Nama (EN)')
                            ->required()
                            ->maxLength(255),
                        Select::make('unit')
                            ->label('Satuan booking')
                            ->options(self::unitOptions())
                            ->required()
                            ->native(false),
                        Toggle::make('active')
                            ->label('Aktif (tampil di situs)')
                            ->default(true),
                    ]),
                Section::make('Deskripsi')
                    ->components([
                        Textarea::make('desc_id')
                            ->label('Deskripsi (ID)')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                        Textarea::make('desc_en')
                            ->label('Deskripsi (EN)')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
                Section::make('Harga, Kapasitas & Durasi')
                    ->columns(3)
                    ->components([
                        TextInput::make('price_idr')
                            ->label('Harga')
                            ->helperText('Dipakai kalau tidak ada diskon/harga musiman aktif.')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->minValue(0),
                        TextInput::make('capacity')
                            ->label('Kapasitas (peserta)')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        TextInput::make('duration_minutes')
                            ->label('Durasi (menit)')
                            ->helperText('Kosongkan jika tidak berlaku (mis. per malam).')
                            ->numeric()
                            ->minValue(1),
                    ]),
                Section::make('Foto')
                    ->components([
                        CatalogFileUpload::make('images')
                            ->label('Foto layanan')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->disk('public')
                            ->directory('services')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
