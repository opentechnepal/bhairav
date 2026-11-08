<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Support\PanelUserSync;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** @var list<string> */
    protected array $panelRoles = [];

    /** @var array{is_banned: bool, ban_reason: ?string} */
    protected array $banFields = [
        'is_banned' => false,
        'ban_reason' => null,
    ];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->panelRoles = array_values($data['panel_roles'] ?? []);
        unset($data['panel_roles'], $data['password_confirmation']);

        $data['email_verified_at'] = ($data['email_verified'] ?? true) ? now() : null;

        unset($data['email_verified']);

        $this->banFields = [
            'is_banned' => (bool) ($data['is_banned'] ?? false),
            'ban_reason' => ($data['is_banned'] ?? false) ? ($data['ban_reason'] ?? null) : null,
        ];

        unset($data['is_banned'], $data['ban_reason']);

        return $data;
    }

    protected function afterCreate(): void
    {
        PanelUserSync::sync($this->record, $this->panelRoles);

        $this->record->forceFill($this->banFields)->save();
    }
}
