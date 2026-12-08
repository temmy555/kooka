<?php

namespace App\Filament\Resources\Rooms\Schemas;

use App\Filament\Forms\Components\CatalogFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dasar')
                    ->columns(2)
                    ->components([
                        TextInput::make('type')
                            ->label('Slug tipe kamar')
                            ->helperText('Slug internal, mis. one_bed_villa — tidak tampil ke tamu.')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('name_id')
                            ->label('Nama (ID)')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('name_en')
                            ->label('Nama (EN)')
                            ->required()
                            ->maxLength(255),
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
                Section::make('Harga & Kapasitas')
                    ->columns(3)
                    ->components([
                        TextInput::make('price_idr')
                            ->label('Harga dasar per malam')
                            ->helperText('Dipakai kalau tidak ada diskon/harga musiman aktif (ERD.md §price_overrides).')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->minValue(0),
                        TextInput::make('capacity')
                            ->label('Kapasitas (orang)')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        TextInput::make('beds')
                            ->label('Jumlah tempat tidur')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        TextInput::make('default_units')
                            ->label('Jumlah unit fisik')
                            ->helperText('Berapa banyak unit tipe kamar ini yang benar-benar ada (AVAILABILITY.md §2), mis. One Bed Villa = 8 unit. Dipakai sebagai stok awal ketersediaan per tanggal.')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->default(1),
                    ]),
                Section::make('Foto')
                    ->components([
                        CatalogFileUpload::make('images')
                            ->label('Foto kamar')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->disk('public')
                            ->directory('rooms')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
