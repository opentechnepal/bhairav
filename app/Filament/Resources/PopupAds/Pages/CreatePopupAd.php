<?php

namespace App\Filament\Resources\PopupAds\Pages;

use App\Filament\Resources\PopupAds\PopupAdResource;
use App\Support\ShopContext;
use Filament\Resources\Pages\CreateRecord;

class CreatePopupAd extends CreateRecord
{
    protected static string $resource = PopupAdResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['shop_id'] = app(ShopContext::class)->id();

        if (blank($data['cta_label'] ?? null)) {
            $data['cta_label'] = 'Shop now';
        }

        return $data;
    }
}
