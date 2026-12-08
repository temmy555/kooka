<?php

namespace App\Filament\Resources\Expenses\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('recordedBy'))
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('category')->label('Kategori')->badge()->searchable()->sortable(),
                TextColumn::make('description')->label('Deskripsi')->limit(60)->searchable(),
                TextColumn::make('amount_idr')->label('Jumlah')->money('IDR')->sortable(),
                TextColumn::make('recordedBy.name')->label('Dicatat oleh'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options(fn () => \App\Models\Expense::query()->distinct()->pluck('category', 'category')->all()),
                Filter::make('date')
                    ->schema([
                        \Filament\Forms\Components\DatePicker::make('from')->label('Dari tanggal'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('date', '<=', $date));
                    }),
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
