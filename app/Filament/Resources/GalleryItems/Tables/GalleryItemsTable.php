<?php

namespace App\Filament\Resources\GalleryItems\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GalleryItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('media_path')->label('Preview')->square(),
                TextColumn::make('category')->label('Kategori')->badge()->searchable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'video' ? 'Video' : 'Foto')
                    ->color(fn (string $state): string => $state === 'video' ? 'warning' : 'gray'),
                TextColumn::make('caption_id')->label('Keterangan (ID)')->limit(40),
                IconColumn::make('is_featured')->label('Sorotan')->boolean(),
                TextColumn::make('sort_order')->label('Urutan')->sortable(),
                IconColumn::make('active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->label('Tipe')->options(['photo' => 'Foto', 'video' => 'Video']),
                TernaryFilter::make('is_featured')->label('Sorotan'),
                TernaryFilter::make('active')->label('Aktif'),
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
