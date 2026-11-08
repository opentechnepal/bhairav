<?php

namespace App\Filament\Resources\Marketing\Pages;

use App\Enums\MarketingContactSource;
use App\Filament\Resources\Marketing\MarketingContactResource;
use App\Support\ShopContext;
use Filament\Resources\Pages\CreateRecord;

class CreateMarketingContact extends CreateRecord
{
    protected static string $resource = MarketingContactResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['shop_id'] = app(ShopContext::class)->id();
        $data['source'] = MarketingContactSource::Manual;

        return $data;
    }
}
