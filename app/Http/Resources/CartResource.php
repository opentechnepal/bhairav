<?php

namespace App\Http\Resources;

use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $summary = app(CartService::class)->getCartSummary($this->resource);

        return array_merge(['id' => (int) $this->id], $summary);
    }
}
