<?php

namespace App\Filament\Resources\EmployeeResource\Pages;

use App\Filament\Resources\EmployeeResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;

class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $perms = $data['admin_permissions'] ?? [];
        $total = count(EmployeeResource::getAllPermissions());

        $data['all_access'] = is_array($perms) && count($perms) >= $total;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // If Full Access toggle is enabled, set all permissions
        if (!empty($data['all_access'])) {
            $data['admin_permissions'] = array_keys(EmployeeResource::getAllPermissions());
        }

        // Clean up transient form attribute
        unset($data['all_access']);

        // Explicitly hash password if a new one was provided, otherwise ignore it
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        return $data;
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Employee Updated')
            ->body("Staff profile for {$this->record->name} has been updated.");
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            $this->getCancelFormAction(),
            Actions\Action::make('block')
                ->label(fn (): string => $this->getRecord()?->is_blocked ? 'Unblock Employee' : 'Block Employee')
                ->icon(fn (): string => $this->getRecord()?->is_blocked ? 'heroicon-o-check-circle' : 'heroicon-o-no-symbol')
                ->color(fn (): string => $this->getRecord()?->is_blocked ? 'success' : 'warning')
                ->button()
                ->requiresConfirmation()
                ->modalHeading(fn (): string => $this->getRecord()?->is_blocked ? 'Restore Employee Access' : 'Suspend Employee Access')
                ->modalDescription(fn () => $this->getRecord()?->is_blocked 
                    ? "Are you sure you want to unblock {$this->getRecord()?->name}? They will be able to access the admin panel."
                    : "Are you sure you want to block {$this->getRecord()?->name}? They will be logged out and cannot access the admin panel.")
                ->action(function () {
                    $record = $this->getRecord();
                    $isBlocked = (bool) $record->is_blocked;
                    $record->update([
                        'is_blocked' => !$isBlocked,
                        'block_reason' => !$isBlocked ? 'Suspended by Admin' : null,
                    ]);
                    Notification::make()
                        ->title(!$isBlocked ? 'Employee Blocked' : 'Employee Access Restored')
                        ->body(!$isBlocked ? "{$record->name}'s access has been suspended." : "{$record->name} can now log into the admin panel again.")
                        ->status(!$isBlocked ? 'warning' : 'success')
                        ->send();
                })
                ->visible(fn (): bool => !($this->getRecord()?->isAdmin())),

            Actions\DeleteAction::make()
                ->label('Delete')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->button()
                ->requiresConfirmation()
                ->modalHeading('Delete Employee')
                ->modalDescription(fn () => "Are you sure you want to delete employee {$this->getRecord()?->name} [{$this->getRecord()?->employee_code}]? This action cannot be undone.")
                ->visible(fn (): bool => EmployeeResource::canDelete($this->getRecord())),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
