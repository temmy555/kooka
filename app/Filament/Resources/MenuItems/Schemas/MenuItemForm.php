<?php

namespace App\Filament\Resources\MenuItems\Schemas;

use App\Filament\Forms\Components\CatalogFileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MenuItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dasar')
                    ->columns(2)
                    ->components([
                        TextInput::make('category')
                            ->label('Kategori')
                            ->helperText('Mis. main, dessert, appetizer.')
                            ->required()
                            ->maxLength(255),
                        Toggle::make('active')
                            ->label('Aktif (tampil di menu)')
                            ->default(true),
                        TextInput::make('name_id')
                            ->label('Nama (ID)')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('name_en')
                            ->label('Nama (EN)')
                            ->required()
                            ->maxLength(255),
                    ]),
                Section::make('Deskripsi')
                    ->components([
                        Textarea::make('desc_id')
                            ->label('Deskripsi (ID)')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                        Textarea::make('desc_en')
                            ->label('Deskripsi (EN)')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Harga & Tag')
                    ->columns(2)
                    ->components([
                        TextInput::make('price_idr')
                            ->label('Harga')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->minValue(0),
                        TagsInput::make('tags')
                            ->label('Tag')
                            ->helperText('Mis. vegetarian, pedas, best seller.')
                            ->placeholder('Tekan Enter untuk menambah tag'),
                    ]),
                Section::make('Varian (opsional)')
                    ->description('Mis. varian ukuran atau topping tambahan.')
                    ->components([
                        Repeater::make('variants')
                            ->label('')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama varian')
                                    ->required(),
                                TextInput::make('extra_price_idr')
                                    ->label('Tambahan harga (Rp)')
                                    ->numeric()
                                    ->default(0),
                            ])
                            ->columns(2)
                            ->addActionLabel('Tambah varian')
                            ->columnSpanFull(),
                    ]),
                Section::make('Foto')
                    ->components([
                        CatalogFileUpload::make('image')
                            ->label('Foto menu')
                            ->image()
                            ->disk('public')
                            ->directory('menu-items')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
