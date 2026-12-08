<?php

namespace App\Filament\Resources\Blocks\Tables;

use App\Filament\Resources\Blocks\Schemas\BlockForm;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BlocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('blockable_type')
                    ->label('Jenis')
                    ->formatStateUsing(fn (string $state): string => BlockForm::blockableTypeOptions()[$state] ?? $state)
                    ->badge(),
                TextColumn::make('blockable_label')
                    ->label('Item'),
                TextColumn::make('date_start')
                    ->label('Dari')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('date_end')
                    ->label('Sampai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(40),
                TextColumn::make('creator.name')
                    ->label('Dibuat oleh'),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('date_start', 'desc')
            ->filters([
                SelectFilter::make('blockable_type')
                    ->label('Jenis')
                    ->options(BlockForm::blockableTypeOptions()),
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
