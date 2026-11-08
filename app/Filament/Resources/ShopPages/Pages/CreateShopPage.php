<?php

namespace App\Filament\Resources\ShopPages\Pages;

use App\Filament\Resources\ShopPages\ShopPageResource;
use App\Support\ShopContext;
use Filament\Resources\Pages\CreateRecord;

class CreateShopPage extends CreateRecord
{
    protected static string $resource = ShopPageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['shop_id'] = app(ShopContext::class)->id();

        return $data;
    }
}
