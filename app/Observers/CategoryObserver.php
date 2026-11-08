<?php

namespace App\Observers;

use App\Models\Category;
use App\Services\CatalogCacheService;

class CategoryObserver
{
    public function saved(Category $category): void
    {
        app(CatalogCacheService::class)->forgetApiCaches($category->shop_id);
    }

    public function deleted(Category $category): void
    {
        app(CatalogCacheService::class)->forgetApiCaches($category->shop_id);
    }
}
