<?php

namespace App\Filament\Resources\ContentBlocks\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ContentBlocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('page')->label('Halaman/Grup')->badge()->sortable(),
                TextColumn::make('block_key')->label('Kunci Blok')->searchable()->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'text' => 'Teks pendek',
                        'richtext' => 'Teks kaya',
                        'image' => 'Gambar',
                        default => $state,
                    }),
                TextColumn::make('value_id')
                    ->label('Isi (ID)')
                    ->limit(60)
                    ->formatStateUsing(fn (?string $state) => $state ? strip_tags($state) : '—'),
                ImageColumn::make('image_path')->label('Gambar')->circular(),
                TextColumn::make('updated_at')->label('Diubah')->dateTime('d M Y H:i')->sortable(),
            ])
            ->defaultSort('page')
            ->filters([
                SelectFilter::make('page')
                    ->options(fn () => \App\Models\ContentBlock::query()->distinct()->pluck('page', 'page')->all()),
                SelectFilter::make('type')->options([
                    'text' => 'Teks pendek',
                    'richtext' => 'Teks kaya',
                    'image' => 'Gambar',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
