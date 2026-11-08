<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicSettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'storeName' => $this->name,
            'primaryColor' => $this->primary_color,
            'accentColor' => $this->accent_color,
            'logo' => $this->logoUrl(),
            'currency' => config('shop.currency'),
            'currencyPrefix' => config('shop.currency_prefix'),
        ];
    }
}
