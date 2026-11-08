<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Enums\CouponType;
use App\Filament\Resources\Coupons\CouponResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCoupon extends EditRecord
{
    protected static string $resource = CouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['type'] ?? null) === CouponType::FreeShipping->value) {
            $data['value'] = 0;
        }

        return $data;
    }
}
