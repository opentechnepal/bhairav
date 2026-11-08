<?php

namespace App\Filament\Resources\Marketing\Pages;

use App\Enums\MarketingCampaignStatus;
use App\Filament\Resources\Marketing\MarketingCampaignResource;
use App\Support\ShopContext;
use Filament\Resources\Pages\CreateRecord;

class CreateMarketingCampaign extends CreateRecord
{
    protected static string $resource = MarketingCampaignResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['shop_id'] = app(ShopContext::class)->id();
        $data['status'] = MarketingCampaignStatus::Draft;

        return $data;
    }
}
