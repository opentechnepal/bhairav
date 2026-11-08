<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

class CatalogCacheService
{
    /** @var list<string> */
    protected const HOMEPAGE_SECTIONS = ['featured', 'sale', 'latest'];

    public function apiTtl(): int
    {
        return (int) config('shop.cache.api_ttl', 600);
    }

    public function homepageTtl(): int
    {
        return (int) config('shop.cache.homepage_ttl', 120);
    }

    public function apiShopKey(int $shopId): string
    {
        return "api.{$shopId}.shop";
    }

    public function apiCategoriesKey(int $shopId): string
    {
        return "api.{$shopId}.categories";
    }

    public function apiPublicSettingsKey(int $shopId): string
    {
        return "api.{$shopId}.settings.public";
    }

    public function homepageProductListKey(int $shopId, string $section): string
    {
        return "home.{$shopId}.{$section}";
    }

    public function homepageHeroSlidesKey(int $shopId): string
    {
        return "home.{$shopId}.hero-slides";
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function rememberApiShop(int $shopId, Closure $callback): mixed
    {
        return Cache::remember($this->apiShopKey($shopId), $this->apiTtl(), $callback);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function rememberApiCategories(int $shopId, Closure $callback): mixed
    {
        return Cache::remember($this->apiCategoriesKey($shopId), $this->apiTtl(), $callback);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function rememberApiPublicSettings(int $shopId, Closure $callback): mixed
    {
        return Cache::remember($this->apiPublicSettingsKey($shopId), $this->apiTtl(), $callback);
    }

    public function forgetApiCaches(int $shopId): void
    {
        Cache::forget($this->apiShopKey($shopId));
        Cache::forget($this->apiCategoriesKey($shopId));
        Cache::forget($this->apiPublicSettingsKey($shopId));
    }

    public function forgetHomepage(int $shopId): void
    {
        foreach (self::HOMEPAGE_SECTIONS as $section) {
            Cache::forget($this->homepageProductListKey($shopId, $section));
        }

        $this->forgetHomepageHeroSlides($shopId);
    }

    public function forgetHomepageHeroSlides(int $shopId): void
    {
        Cache::forget($this->homepageHeroSlidesKey($shopId));
    }

    public function forgetAllForShop(int $shopId): void
    {
        $this->forgetApiCaches($shopId);
        $this->forgetHomepage($shopId);
    }
}
