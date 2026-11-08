<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Enums\CouponType;
use App\Filament\Resources\Coupons\CouponResource;
use App\Support\ShopContext;
use Filament\Resources\Pages\CreateRecord;

class CreateCoupon extends CreateRecord
{
    protected static string $resource = CouponResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['shop_id'] = app(ShopContext::class)->id();

        if (($data['type'] ?? null) === CouponType::FreeShipping->value) {
            $data['value'] = 0;
        }

        return $data;
    }
}
