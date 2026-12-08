<?php

namespace App\Filament\Resources\GalleryItems\Schemas;

use App\Filament\Forms\Components\CatalogFileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * ADMIN-PANEL.md — "Galeri Pengalaman" (gallery_items, ERD.md §14).
 * `type` dibuat ->live() supaya field foto/video di bawahnya menyesuaikan
 * tanpa submit dulu, pola yang sama dengan ContentBlockForm. TIDAK ada
 * risiko bug "[object Object]" seperti ContentBlockForm (5 Jul 2026) di
 * sini — `media_path` dipakai ulang di kedua section (foto & thumbnail
 * video) tapi keduanya SAMA-SAMA `CatalogFileUpload`, jadi representasi
 * state-nya konsisten (array path), tidak ada dua tipe komponen berbeda
 * yang berebut satu statePath dengan cast yang beda seperti kasus
 * TextInput vs RichEditor kemarin.
 */
class GalleryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kategori & Tipe')
                    ->columns(2)
                    ->components([
                        TextInput::make('category')
                            ->label('Kategori')
                            ->helperText('Slug bebas, konsisten supaya filter di situs rapi — mis. kamar_suite, taman_umum, momen_tamu.')
                            ->required()
                            ->maxLength(50),
                        Select::make('type')
                            ->label('Tipe')
                            ->options(['photo' => 'Foto', 'video' => 'Video'])
                            ->required()
                            ->live(),
                        Toggle::make('is_featured')
                            ->label('Tampilkan di Sorotan')
                            ->helperText('Sorotan = filmstrip di bagian atas galeri. Item tetap muncul juga di grid "Jelajahi Semua" di bawahnya.')
                            ->default(false),
                        Toggle::make('active')
                            ->label('Aktif (tampil di situs)')
                            ->default(true),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->default(0),
                    ]),
                Section::make('Foto')
                    ->visible(fn (Get $get): bool => $get('type') === 'photo')
                    ->components([
                        CatalogFileUpload::make('media_path')
                            ->label('Gambar')
                            ->image()
                            ->disk('public')
                            ->directory('gallery')
                            ->columnSpanFull(),
                    ]),
                Section::make('Video')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => $get('type') === 'video')
                    ->components([
                        CatalogFileUpload::make('media_path')
                            ->label('Thumbnail Video')
                            ->helperText('Gambar preview yang tampil sebelum video diputar.')
                            ->image()
                            ->disk('public')
                            ->directory('gallery')
                            ->columnSpanFull(),
                        TextInput::make('video_url')
                            ->label('Link Video')
                            ->url()
                            ->helperText('Link YouTube otomatis diputar langsung (embed). Link lain (mis. Instagram) dibuka di tab baru saat diklik.')
                            ->required(fn (Get $get): bool => $get('type') === 'video'),
                        TextInput::make('duration_label')
                            ->label('Label Durasi')
                            ->helperText('Opsional, cuma teks tampilan, mis. "0:32". Diisi manual, bukan otomatis dari file video.')
                            ->maxLength(10),
                    ]),
                Section::make('Keterangan')
                    ->columns(2)
                    ->components([
                        TextInput::make('caption_id')
                            ->label('Keterangan (ID)')
                            ->maxLength(150),
                        TextInput::make('caption_en')
                            ->label('Keterangan (EN)')
                            ->maxLength(150),
                    ]),
            ]);
    }
}
