<?php

namespace App\Observers;

use App\Models\Shop;
use App\Services\CatalogCacheService;
use App\Services\ShopService;
use App\Support\ShopResolver;

class ShopObserver
{
    public function saved(Shop $shop): void
    {
        app(ShopService::class)->clearCache($shop);
        app(CatalogCacheService::class)->forgetAllForShop($shop->id);
        ShopResolver::forgetCacheFor($shop);

        if ($shop->wasChanged('slug') && filled($shop->getOriginal('slug'))) {
            ShopResolver::forgetSlugCache((string) $shop->getOriginal('slug'));
        }

        if ($shop->wasChanged('domain') && filled($shop->getOriginal('domain'))) {
            ShopResolver::forgetHostCache((string) $shop->getOriginal('domain'));
        }
    }
}
