<?php

namespace App\Filament\Resources\Blocks\Schemas;

use App\Models\Room;
use App\Models\Service;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

// ADMIN-PANEL.md §3.4 — Blok Manual (maintenance/acara privat). Akses:
// Owner + Front Desk (diatur lewat permission Shield, bukan di form ini).
class BlockForm
{
    public static function blockableTypeOptions(): array
    {
        return [
            'room_type' => 'Tipe Kamar',
            'service' => 'Layanan',
            // 'room_unit' sengaja tidak ditawarkan di sini — penetapan unit
            // fisik masih DITUNDA (ERD.md §2/§13), kolom enum-nya sudah ada
            // di migration untuk masa depan tapi belum ada model/data-nya.
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Apa yang diblok')
                    ->columns(2)
                    ->components([
                        Select::make('blockable_type')
                            ->label('Jenis')
                            ->options(self::blockableTypeOptions())
                            ->required()
                            ->native(false)
                            ->live()
                            // Ganti jenis -> pilihan item di bawah harus di-reset,
                            // supaya tidak ketinggalan ID dari jenis sebelumnya.
                            ->afterStateUpdated(fn (\Filament\Schemas\Components\Utilities\Set $set) => $set('blockable_id', null)),
                        Select::make('blockable_id')
                            ->label('Item')
                            ->required()
                            ->native(false)
                            ->options(function (Get $get) {
                                return match ($get('blockable_type')) {
                                    'room_type' => Room::query()->orderBy('name_id')->pluck('name_id', 'id'),
                                    'service' => Service::query()->orderBy('name_id')->pluck('name_id', 'id'),
                                    default => [],
                                };
                            })
                            ->disabled(fn (Get $get) => blank($get('blockable_type')))
                            ->searchable(),
                    ]),
                Section::make('Rentang & alasan')
                    ->columns(2)
                    ->components([
                        DatePicker::make('date_start')
                            ->label('Dari tanggal')
                            ->native(false)
                            ->required(),
                        DatePicker::make('date_end')
                            ->label('Sampai tanggal')
                            ->native(false)
                            ->required()
                            ->afterOrEqual('date_start'),
                        Textarea::make('reason')
                            ->label('Alasan')
                            ->helperText('Mis. "Maintenance AC", "Acara privat keluarga pemilik".')
                            ->required()
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
