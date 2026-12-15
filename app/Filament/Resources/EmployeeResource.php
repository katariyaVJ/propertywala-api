<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmployeeResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Staff & Lead Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Employee';

    protected static ?string $modelLabel = 'Employee';

    protected static ?string $pluralModelLabel = 'Employee';

    /**
     * Auto-generate the next sequential Employee Code (e.g. EMP-01, EMP-02, ...)
     */
    public static function generateNextEmployeeCode(): string
    {
        $codes = User::whereNotNull('employee_code')->pluck('employee_code');
        $maxNum = 0;

        foreach ($codes as $code) {
            if (preg_match('/(?:EMP|STAFF)[-_]?(\d+)/i', (string) $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        return sprintf('EMP-%02d', $maxNum + 1);
    }

    /**
     * Complete list of admin panel feature permissions
     */
    public static function getAllPermissions(): array
    {
        return [
            'properties.view' => 'Properties: View All Listings & Auctions',
            'properties.create' => 'Properties: Add New Property / Auction Asset',
            'properties.edit' => 'Properties: Edit Property Details',
            'properties.approve_reject' => 'Properties: ⚡ Approve & Publish Under-Review Listings',
            'properties.delete' => 'Properties: Delete Listings (High Risk)',
            'bank_auctions.manage' => 'Bank Auctions: Manage Bank & Vehicle Auctions',
            'new_projects.manage' => 'New Projects: Manage Builder Projects & Units',
            'leads.view_manage' => 'Buyer Leads: View & Contact Buyer Inquiries',
            'experts.manage' => 'Service Directory: Review & Approve Service Experts',
            'users.manage' => 'Staff: Manage Employees & Permissions',
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->isAdmin() || (auth()->user()?->hasAdminPermission('users.manage') ?? false);
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->isAdmin() || (auth()->user()?->hasAdminPermission('users.manage') ?? false);
    }

    public static function canEdit($record): bool
    {
        if ($record->isAdmin()) {
            return auth()->user()?->isAdmin() ?? false;
        }

        return auth()->user()?->isAdmin() || (auth()->user()?->hasAdminPermission('users.manage') ?? false);
    }

    public static function canDelete($record): bool
    {
        if (!$record) {
            return false;
        }

        // 1. Only Admin has the permission to delete employees
        if (!auth()->user()?->isAdmin()) {
            return false;
        }

        // 2. Admin cannot delete their own active account
        if ($record->id === auth()->id()) {
            return false;
        }

        // 3. Admin account cannot be deleted; only employees can be deleted
        if ($record->isAdmin()) {
            return false;
        }

        // 4. Admin can delete employees
        return true;
    }

    /**
     * Scope query so only Employees and Admins are displayed (normal mobile app users are excluded)
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where(function ($query) {
                $query->whereIn('role', ['Employee', 'employee', 'Staff', 'staff', 'Manager', 'manager', 'Telecaller', 'telecaller', 'Field Executive', 'field executive'])
                      ->orWhereIn('role', ['admin', 'superadmin', 'SuperAdmin', 'Admin']);
            });
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Employee Credentials & Profile')
                ->description('Create or update employee profile. Credentials are used to log in at /admin.')
                ->schema([
                    Forms\Components\TextInput::make('employee_code')
                        ->label('Emp ID')
                        ->default(fn () => static::generateNextEmployeeCode())
                        ->required()
                        ->unique(table: 'users', column: 'employee_code', ignoreRecord: true)
                        ->helperText('Auto-generated sequential ID (e.g. EMP-01). Editable if needed.')
                        ->maxLength(50),

                    Forms\Components\TextInput::make('name')
                        ->label('Full Name')
                        ->placeholder('e.g. Rajesh Patel')
                        ->required()
                        ->maxLength(120),

                    Forms\Components\TextInput::make('email')
                        ->label('Email Address')
                        ->email()
                        ->placeholder('e.g. emp1@propertywala.com')
                        ->required()
                        ->unique(table: 'users', column: 'email', ignoreRecord: true)
                        ->helperText('Employee will use this email to log into the admin panel.'),

                    Forms\Components\TextInput::make('password')
                        ->label('Password')
                        ->password()
                        ->revealable()
                        ->minLength(6)
                        ->maxLength(100)
                        ->dehydrated(fn ($state) => filled($state))
                        ->required(fn (string $context): bool => $context === 'create')
                        ->helperText('Required when creating an employee. Leave blank on edit to keep unchanged.'),

                    Forms\Components\TextInput::make('phone')
                        ->label('Mobile Number')
                        ->tel()
                        ->placeholder('e.g. 9876500001')
                        ->nullable()
                        ->unique(table: 'users', column: 'phone', ignoreRecord: true),

                    Forms\Components\TextInput::make('daily_target')
                        ->label('Daily Property Target')
                        ->numeric()
                        ->default(10)
                        ->minValue(1)
                        ->maxValue(500)
                        ->required()
                        ->helperText('Number of properties/vehicles this employee should list per day (default: 10).'),
                ])->columns(2),

            Forms\Components\Section::make('Role & Feature Permissions')
                ->description('Assign which modules and features this employee is allowed to access and manage.')
                ->schema([
                    Forms\Components\Toggle::make('all_access')
                        ->label('⚡ Grant Full Access (All Features)')
                        ->helperText('When enabled, automatically grants all 10 feature permissions.')
                        ->live()
                        ->afterStateUpdated(function (Forms\Set $set, $state) {
                            if ($state) {
                                $set('admin_permissions', array_keys(static::getAllPermissions()));
                            } else {
                                $set('admin_permissions', []);
                            }
                        })
                        ->default(false),

                    Forms\Components\CheckboxList::make('admin_permissions')
                        ->label('Individual Feature Permissions')
                        ->options(static::getAllPermissions())
                        ->columns(2)
                        ->bulkToggleable()
                        ->helperText('Admin always has full system access. Employees will only see enabled modules.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee_code')
                    ->label('Emp ID')
                    ->badge()
                    ->color('info')
                    ->placeholder('ADMIN')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (User $record): string => (string) ($record->email ?? '')),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Mobile Number')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('access_summary')
                    ->label('Access Permissions')
                    ->state(function (User $record): string {
                        if ($record->isAdmin()) {
                            return '⚡ Full Access (Admin)';
                        }
                        $perms = $record->admin_permissions ?? [];
                        $total = count(static::getAllPermissions());
                        if (count($perms) >= $total) {
                            return '⚡ Full Access (All Features)';
                        }
                        if (empty($perms)) {
                            return 'Restricted (0 Features)';
                        }
                        return count($perms) . " of {$total} Features";
                    })
                    ->badge()
                    ->color(fn (string $state): string => str_contains($state, 'Full Access') ? 'success' : 'warning'),

                Tables\Columns\TextColumn::make('today_progress')
                    ->label("Today's Target")
                    ->state(function (User $record): string {
                        $todayCount = \App\Models\Property::where('is_deleted', false)
                            ->whereDate('created_at', \Carbon\Carbon::today())
                            ->where('created_by_user_id', $record->id)
                            ->count();
                        $target = (int) ($record->daily_target ?: 10);
                        return "{$todayCount} / {$target}";
                    })
                    ->badge()
                    ->color(function (User $record): string {
                        $todayCount = \App\Models\Property::where('is_deleted', false)
                            ->whereDate('created_at', \Carbon\Carbon::today())
                            ->where('created_by_user_id', $record->id)
                            ->count();
                        $target = (int) ($record->daily_target ?: 10);
                        if ($todayCount >= $target) return 'success';
                        if ($todayCount > 0) return 'warning';
                        return 'danger';
                    }),

                Tables\Columns\TextColumn::make('total_listed')
                    ->label('Total Listed')
                    ->state(fn (User $record): int => \App\Models\Property::where('is_deleted', false)
                        ->where('created_by_user_id', $record->id)
                        ->count())
                    ->badge()
                    ->color('primary'),

                Tables\Columns\IconColumn::make('is_blocked')
                    ->label('Active Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-no-symbol')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Added Date')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_blocked')
                    ->label('Account Status')
                    ->placeholder('All Employees')
                    ->trueLabel('Blocked Employees Only')
                    ->falseLabel('Active Employees Only'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make()
                        ->label('Edit')
                        ->icon('heroicon-o-pencil-square'),

                    Tables\Actions\Action::make('block')
                        ->label('Block')
                        ->icon('heroicon-o-no-symbol')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Suspend Employee Access')
                        ->modalDescription(fn (User $record) => "Are you sure you want to block {$record->name}? They will be logged out and cannot access the admin panel.")
                        ->action(function (User $record) {
                            $record->update(['is_blocked' => true, 'block_reason' => 'Suspended by Admin']);
                            Notification::make()
                                ->title('Employee Blocked')
                                ->body("{$record->name}'s access has been suspended.")
                                ->warning()
                                ->send();
                        })
                        ->visible(fn (User $record) => !$record->is_blocked && !$record->isAdmin()),

                    Tables\Actions\Action::make('unblock')
                        ->label('Unblock')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function (User $record) {
                            $record->update(['is_blocked' => false, 'block_reason' => null]);
                            Notification::make()
                                ->title('Employee Access Restored')
                                ->body("{$record->name} can now log into the admin panel again.")
                                ->success()
                                ->send();
                        })
                        ->visible(fn (User $record) => (bool) $record->is_blocked && !$record->isAdmin()),

                    Tables\Actions\DeleteAction::make()
                        ->label('Delete')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Delete Employee')
                        ->modalDescription(fn (User $record) => "Are you sure you want to delete employee {$record->name} [{$record->employee_code}]? This action cannot be undone.")
                        ->visible(fn (User $record): bool => static::canDelete($record)),
                ])
                ->icon('heroicon-m-ellipsis-vertical')
                ->tooltip('Actions'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->filter(fn (User $record) => static::canDelete($record))->each->delete();
                        })
                        ->visible(fn () => auth()->user()?->isAdmin()),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\EmployeeResource\RelationManagers\ListedPropertiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployees::route('/'),
            'create' => Pages\CreateEmployee::route('/create'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }
}
