<?php

namespace App\Filament\Resources\EmployeeResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListedPropertiesRelationManager extends RelationManager
{
    protected static string $relationship = 'createdProperties';

    protected static ?string $title = 'Properties Listed by This Employee';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->where('is_deleted', false)->latest())
            ->columns([
                Tables\Columns\TextColumn::make('property_code')
                    ->label('Code')
                    ->badge()
                    ->color('info')
                    ->searchable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Property / Vehicle')
                    ->searchable()
                    ->limit(35),
                Tables\Columns\TextColumn::make('asset_type')
                    ->label('Type')
                    ->badge(),
                Tables\Columns\TextColumn::make('city')
                    ->label('City')
                    ->searchable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Price')
                    ->money('INR'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Under Review' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Listed On')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('date')
                            ->label('Filter by Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['date'] ?? null,
                            fn (Builder $q, $date): Builder => $q->whereDate('created_at', $date)
                        );
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn ($record): string => \App\Filament\Resources\PropertyResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
