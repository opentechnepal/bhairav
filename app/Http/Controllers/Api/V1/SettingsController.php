<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicSettingsResource;
use App\Services\CatalogCacheService;
use App\Support\ShopContext;

class SettingsController extends Controller
{
    public function publicSettings(ShopContext $shopContext, CatalogCacheService $catalogCache)
    {
        $shop = $shopContext->get();

        $payload = $catalogCache->rememberApiPublicSettings(
            $shop->id,
            fn () => (new PublicSettingsResource($shop))->resolve(),
        );

        return response()->json(['data' => $payload]);
    }
}
