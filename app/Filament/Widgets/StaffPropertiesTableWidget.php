<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PropertyResource;
use App\Models\Property;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class StaffPropertiesTableWidget extends BaseWidget
{
    protected static ?string $heading = 'Staff Property Entries (Date-Wise)';

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Property::query()
                    ->with('creator')
                    ->where('is_deleted', false)
                    ->whereNotNull('created_by_user_id')
                    ->latest()
            )
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Staff Name')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->placeholder('Admin'),
                Tables\Columns\TextColumn::make('property_code')
                    ->label('Code')
                    ->badge()
                    ->color('gray')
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
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Under Review' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('created_by_user_id')
                    ->label('Staff Member')
                    ->options(fn () => User::whereIn('role', ['Employee', 'employee', 'Staff', 'staff', 'Manager', 'manager', 'Telecaller', 'telecaller', 'Field Executive', 'field executive', 'admin', 'Admin'])
                        ->pluck('name', 'id')
                        ->toArray()),
                Tables\Filters\Filter::make('date')
                    ->form([
                        DatePicker::make('created_date')->label('Date'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['created_date'] ?? null,
                        fn (Builder $q, $date): Builder => $q->whereDate('created_at', $date)
                    )),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Property $record): string => PropertyResource::getUrl('edit', ['record' => $record])),
            ])
            ->defaultPaginationPageOption(5);
    }
}
