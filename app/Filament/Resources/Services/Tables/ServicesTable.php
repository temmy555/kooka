<?php

namespace App\Filament\Resources\Services\Tables;

use App\Filament\Resources\Services\Schemas\ServiceForm;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_id')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('unit')
                    ->label('Satuan')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ServiceForm::unitOptions()[$state] ?? $state),
                TextColumn::make('price_idr')
                    ->label('Harga')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('capacity')
                    ->label('Kapasitas')
                    ->sortable(),
                TextColumn::make('duration_minutes')
                    ->label('Durasi')
                    ->suffix(' menit')
                    ->placeholder('—'),
                IconColumn::make('active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('name_id')
            ->filters([
                SelectFilter::make('unit')
                    ->label('Satuan')
                    ->options(ServiceForm::unitOptions()),
                TernaryFilter::make('active')
                    ->label('Status aktif'),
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
