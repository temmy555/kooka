<?php

namespace App\Filament\Resources\PriceOverrides\Schemas;

use App\Models\Room;
use App\Models\Service;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * ADMIN-PANEL.md §3.6 — form "Diskon & Harga Musiman". `bookable_type`
 * dibuat ->live() supaya opsi `bookable_id` di bawahnya langsung
 * menyesuaikan (kamar atau layanan) tanpa submit dulu, pola yang sama
 * dengan `type` reaktif di ContentBlockForm (Tahap 10). Placeholder
 * "preview" menunjukkan tampilan harga coret ke tamu SEBELUM disimpan,
 * sesuai catatan ADMIN-PANEL.md §3.6.
 */
class PriceOverrideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Item yang Didiskon/Dinaikkan')
                    ->columns(2)
                    ->components([
                        Select::make('bookable_type')
                            ->label('Jenis Item')
                            ->options(['room' => 'Kamar', 'service' => 'Layanan'])
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('bookable_id', null)),
                        Select::make('bookable_id')
                            ->label('Kamar/Layanan')
                            ->options(fn (Get $get): array => match ($get('bookable_type')) {
                                'room' => Room::query()->pluck('name_id', 'id')->all(),
                                'service' => Service::query()->pluck('name_id', 'id')->all(),
                                default => [],
                            })
                            ->searchable()
                            ->required()
                            ->live()
                            ->disabled(fn (Get $get): bool => blank($get('bookable_type')))
                            ->helperText('Pilih Jenis Item dulu.'),
                    ]),
                Section::make('Detail Promo/Harga Musiman')
                    ->columns(2)
                    ->components([
                        TextInput::make('label')
                            ->label('Label')
                            ->helperText('Ditampilkan ke tamu, mis. "Promo 17 Agustus" atau "Harga Malam Tahun Baru".')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        TextInput::make('override_price_idr')
                            ->label('Harga berlaku selama periode ini')
                            ->helperText('Boleh lebih rendah (diskon) atau lebih tinggi (harga musiman/libur) dari harga dasar.')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->live()
                            ->minValue(0),
                        TextInput::make('priority')
                            ->label('Prioritas')
                            ->helperText('Kalau ada >1 override aktif tumpang tindih untuk item yang sama, prioritas tertinggi menang.')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        DatePicker::make('date_start')
                            ->label('Berlaku mulai')
                            ->helperText('Kosongkan = berlaku sejak sekarang.')
                            ->native(false),
                        DatePicker::make('date_end')
                            ->label('Berlaku sampai')
                            ->helperText('Kosongkan = tanpa tanggal akhir, aktif sampai dinonaktifkan manual.')
                            ->native(false),
                        Toggle::make('show_strikethrough')
                            ->label('Tampilkan harga dasar dicoret')
                            ->helperText('Nyalakan untuk promo/diskon. Matikan untuk kenaikan harga musiman/hari libur supaya tidak terlihat seolah sedang diskon.')
                            ->default(true)
                            ->live(),
                        Toggle::make('active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
                Section::make('Preview ke Tamu')
                    ->components([
                        Placeholder::make('preview')
                            ->label('')
                            ->content(function (Get $get): string {
                                $type = $get('bookable_type');
                                $id = $get('bookable_id');
                                $override = (int) ($get('override_price_idr') ?? 0);

                                if (blank($type) || blank($id) || $override <= 0) {
                                    return 'Pilih kamar/layanan dan isi harga override untuk melihat preview.';
                                }

                                $base = $type === 'room'
                                    ? Room::find($id)?->price_idr
                                    : Service::find($id)?->price_idr;

                                if ($base === null) {
                                    return 'Item tidak ditemukan.';
                                }

                                $baseFmt = 'Rp '.number_format((float) $base, 0, ',', '.');
                                $overrideFmt = 'Rp '.number_format($override, 0, ',', '.');

                                return $get('show_strikethrough')
                                    ? "{$baseFmt} (dicoret) → {$overrideFmt}"
                                    : "{$overrideFmt} (harga musiman, tanpa coret)";
                            }),
                    ]),
            ]);
    }
}
