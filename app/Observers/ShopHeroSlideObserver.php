<?php

namespace App\Observers;

use App\Models\ShopHeroSlide;
use App\Services\CatalogCacheService;

class ShopHeroSlideObserver
{
    public function saved(ShopHeroSlide $slide): void
    {
        app(CatalogCacheService::class)->forgetHomepageHeroSlides($slide->shop_id);
    }

    public function deleted(ShopHeroSlide $slide): void
    {
        $this->saved($slide);
    }
}
