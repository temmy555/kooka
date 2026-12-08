<?php

namespace App\Filament\Resources\ContentBlocks\Schemas;

use App\Filament\Forms\Components\CatalogFileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

// ADMIN-PANEL.md §3.7 — form berubah sesuai `type` (text/richtext/image).
// `type` dibuat ->live() supaya field teks/gambar di bawahnya langsung
// menyesuaikan tanpa submit dulu (Filament reactive form).
//
// PENTING (bug ditemukan 5 Jul 2026): field teks-pendek dan teks-kaya TIDAK
// BOLEH berbagi statePath yang sama ('value_id'/'value_en'), walau cuma satu
// yang pernah terlihat sekaligus (Get::visible() cuma menyembunyikan
// TAMPILAN, Filament tetap meng-hidrasi SEMUA komponen dalam schema).
// RichEditor menyimpan state internalnya sebagai dokumen JSON Tiptap
// (array), bukan string biasa — begitu RichEditor::make('value_id')
// dihidrasi, ia MENIMPA entry 'value_id' yang sama di shared form state
// dengan array itu, dan TextInput yang membaca entry SAMA lalu menampilkan
// array itu sebagai literal "[object Object]". Solusinya: tiap tipe field
// pakai statePath SENDIRI ('value_id_text' vs 'value_id_richtext'), lalu
// dipetakan ke kolom asli 'value_id' cuma saat fill (baca dari DB) dan save
// (tulis ke DB) lewat helper di bawah — dipakai dari CreateContentBlock/
// EditContentBlock.
class ContentBlockForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Blok Konten')
                    ->columns(2)
                    ->components([
                        TextInput::make('page')
                            ->label('Halaman/Grup')
                            ->helperText('Label pengelompokan di admin (mis. "home", "about") — situs publik tetap satu halaman, ini cuma navigasi.')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('block_key')
                            ->label('Kunci Blok')
                            ->helperText('Slug unik per halaman, mis. hero_title, about_image. Dipakai kode untuk mengambil isi blok ini.')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, Get $get) => $rule->where('page', $get('page'))),
                        Select::make('type')
                            ->label('Tipe Konten')
                            ->options([
                                'text' => 'Teks pendek',
                                'richtext' => 'Teks kaya (paragraf/format)',
                                'image' => 'Gambar',
                            ])
                            ->required()
                            ->live()
                            ->helperText('Menentukan jenis input di bawah. Ubah tipe pada blok yang sudah dipakai kode publik bisa membuat tampilan kosong sampai kode ikut disesuaikan.'),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->default(0),
                    ]),
                Section::make('Isi (Teks Pendek)')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => $get('type') === 'text')
                    ->components([
                        TextInput::make('value_id_text')->label('Bahasa Indonesia')->maxLength(1000),
                        TextInput::make('value_en_text')->label('English')->maxLength(1000),
                    ]),
                Section::make('Isi (Teks Kaya)')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => $get('type') === 'richtext')
                    ->components([
                        RichEditor::make('value_id_richtext')->label('Bahasa Indonesia'),
                        RichEditor::make('value_en_richtext')->label('English'),
                    ]),
                Section::make('Isi (Gambar)')
                    ->visible(fn (Get $get): bool => $get('type') === 'image')
                    ->components([
                        CatalogFileUpload::make('image_path')
                            ->label('Gambar')
                            ->image()
                            ->disk('public')
                            ->directory('content-blocks')
                            ->helperText('Satu gambar, tanpa versi bahasa terpisah. Kalau video di bawah diisi, gambar ini tetap dipakai sebagai poster/cadangan (tampil kalau video gagal dimuat).'),
                        CatalogFileUpload::make('video_path')
                            ->label('Video Looping (opsional)')
                            ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                            ->disk('public')
                            ->directory('content-blocks')
                            ->maxSize(20 * 1024) // 20MB — video pendek loop, bukan film penuh.
                            ->helperText('Opsional. Kalau diisi, gambar di atas diganti video yang berputar otomatis TANPA suara (loop, muted) — cocok untuk klip suasana pendek 5-15 detik. Kompres dulu ke ukuran kecil (idealnya di bawah beberapa MB) supaya halaman tetap cepat dimuat. Kosongkan untuk tetap pakai gambar biasa.'),
                    ]),
                // Fallback kalau `type` belum dipilih sama sekali (create baru) —
                // mencegah form terlihat kosong tanpa field isi apa pun. Statis,
                // tidak diikat ke statePath data apa pun (disabled, tidak pernah
                // perlu menampilkan/menyimpan nilai).
                Section::make('Isi')
                    ->visible(fn (Get $get): bool => blank($get('type')))
                    ->components([
                        Textarea::make('placeholder_no_type')
                            ->label('Bahasa Indonesia (isi setelah pilih tipe konten)')
                            ->dehydrated(false)
                            ->disabled(),
                    ]),
            ]);
    }

    /**
     * Dipanggil dari EditContentBlock::mutateFormDataBeforeFill(). Salin
     * nilai kolom asli DB ('value_id'/'value_en') ke KEDUA statePath
     * form khusus-tipe supaya section yang sedang aktif langsung tampil
     * benar, dan section lain (kalau admin ganti tipe secara live) juga
     * sudah terisi wajar alih-alih kosong.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function expandValueFields(array $data): array
    {
        $data['value_id_text'] = $data['value_id_richtext'] = $data['value_id'] ?? null;
        $data['value_en_text'] = $data['value_en_richtext'] = $data['value_en'] ?? null;

        return $data;
    }

    /**
     * Dipanggil dari CreateContentBlock::mutateFormDataBeforeCreate() dan
     * EditContentBlock::mutateFormDataBeforeSave(). Berdasarkan `type` yang
     * dipilih, pilih SATU statePath form yang relevan dan tulis isinya ke
     * kolom asli 'value_id'/'value_en', lalu buang keempat statePath form
     * sementara (bukan kolom asli, jangan sampai ikut ke Model::create()/
     * update() — proyek ini tidak mengaktifkan strict mass-assignment
     * exception, tapi tetap dibersihkan eksplisit demi kejelasan).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function collapseValueFields(array $data): array
    {
        $type = $data['type'] ?? null;

        $data['value_id'] = match ($type) {
            'text' => $data['value_id_text'] ?? null,
            'richtext' => $data['value_id_richtext'] ?? null,
            default => null,
        };
        $data['value_en'] = match ($type) {
            'text' => $data['value_en_text'] ?? null,
            'richtext' => $data['value_en_richtext'] ?? null,
            default => null,
        };

        unset(
            $data['value_id_text'], $data['value_en_text'],
            $data['value_id_richtext'], $data['value_en_richtext'],
            $data['placeholder_no_type'],
        );

        return $data;
    }
}
