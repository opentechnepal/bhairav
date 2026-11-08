<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\CatalogCacheService;

class ProductObserver
{
    public function saved(Product $product): void
    {
        app(CatalogCacheService::class)->forgetHomepage($product->shop_id);
    }

    public function deleted(Product $product): void
    {
        app(CatalogCacheService::class)->forgetHomepage($product->shop_id);
    }
}
