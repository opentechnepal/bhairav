<?php

namespace App\Filament\Resources\Shops\Pages;

use App\Filament\Resources\Shops\ShopResource;
use App\Models\Shop;
use App\Models\User;
use App\Services\ShopBrandingService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditShop extends EditRecord
{
    protected static string $resource = ShopResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        if (! $this->userIsAdvancedAdmin()) {
            $data['slug'] = $record->slug;
            $data['domain'] = $record->domain;
            $data['theme_key'] = $record->theme_key;
        }

        if (! array_key_exists('is_active', $data) || $data['is_active'] === null) {
            $data['is_active'] = $record->is_active;
        }

        if (! filled($data['slug'] ?? null)) {
            $data['slug'] = $record->slug;
        }

        foreach (['logo_path', 'favicon_path', 'hero_image_path', 'manual_payment_qr_path'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = Shop::normalizeImagePath($data[$field]);
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        app(ShopBrandingService::class)->optimizeBrandingImages($this->record->fresh());
    }

    protected function userIsAdvancedAdmin(): bool
    {
        $user = Auth::user();

        return $user instanceof User && ($user->isAdmin() || $user->hasRole('super_admin'));
    }
}
