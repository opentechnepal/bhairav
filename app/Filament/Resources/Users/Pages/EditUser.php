<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Support\PanelUserSync;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var list<string> */
    protected array $panelRoles = [];

    /** @var array{is_banned: bool, ban_reason: ?string} */
    protected array $banFields = [
        'is_banned' => false,
        'ban_reason' => null,
    ];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (): void {
                    PanelUserSync::assertCanDelete($this->record, auth()->user());
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['panel_roles'] = $this->record->roles
            ->pluck('name')
            ->intersect(PanelUserSync::PANEL_ROLES)
            ->values()
            ->all();
        $data['email_verified'] = $this->record->hasVerifiedEmail();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->panelRoles = array_values($data['panel_roles'] ?? []);
        unset($data['panel_roles'], $data['password_confirmation']);

        PanelUserSync::assertCanChangeSuperAdminRoles($this->record, $this->panelRoles);

        if (! filled($data['password'] ?? null)) {
            unset($data['password']);
        }

        if (array_key_exists('email_verified', $data)) {
            if ($data['email_verified']) {
                $data['email_verified_at'] = $this->record->email_verified_at ?? now();
            } else {
                $data['email_verified_at'] = null;
            }
        }

        unset($data['email_verified']);

        $this->banFields = [
            'is_banned' => (bool) ($data['is_banned'] ?? false),
            'ban_reason' => ($data['is_banned'] ?? false) ? ($data['ban_reason'] ?? null) : null,
        ];

        unset($data['is_banned'], $data['ban_reason']);

        return $data;
    }

    protected function afterSave(): void
    {
        PanelUserSync::sync($this->record, $this->panelRoles);

        $this->record->forceFill($this->banFields)->save();
    }
}
