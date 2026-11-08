<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ShopResource;
use App\Services\CatalogCacheService;
use App\Support\ShopContext;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function show(ShopContext $shopContext, Request $request, CatalogCacheService $catalogCache)
    {
        $shop = $shopContext->get();

        $payload = $catalogCache->rememberApiShop(
            $shop->id,
            fn () => ShopResource::cachedPayload($shop),
        );

        $payload['popup_ad'] = ShopResource::popupAdPayload($shop, $request);

        return response()->json(['data' => $payload]);
    }
}
