<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Shop;
use App\Services\CatalogCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class CatalogCacheTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_shop_api_uses_cache_and_invalidates_on_shop_update(): void
    {
        Cache::flush();

        $shop = Shop::where('slug', 'default')->first();
        $cache = app(CatalogCacheService::class);

        $this->getJson('/api/v1/shop')->assertOk();

        $this->assertTrue(Cache::has($cache->apiShopKey($shop->id)));

        $cached = Cache::get($cache->apiShopKey($shop->id));
        $this->assertSame('Test Shop', $cached['name']);

        $shop->update(['name' => 'Renamed Shop']);

        $this->assertFalse(Cache::has($cache->apiShopKey($shop->id)));

        $this->getJson('/api/v1/shop')
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed Shop');
    }

    public function test_categories_api_cache_invalidates_on_category_save(): void
    {
        Cache::flush();

        $shop = Shop::where('slug', 'default')->first();
        $cache = app(CatalogCacheService::class);

        Category::create([
            'shop_id' => $shop->id,
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->getJson('/api/v1/categories')->assertOk();

        $this->assertTrue(Cache::has($cache->apiCategoriesKey($shop->id)));

        Category::where('slug', 'electronics')->first()->update(['name' => 'Gadgets']);

        $this->assertFalse(Cache::has($cache->apiCategoriesKey($shop->id)));

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Gadgets');
    }

    public function test_shop_api_popup_ad_is_not_cached_with_seen_cookie(): void
    {
        Cache::flush();

        $shop = Shop::where('slug', 'default')->first();
        $cache = app(CatalogCacheService::class);

        $this->getJson('/api/v1/shop')->assertOk();
        $this->assertTrue(Cache::has($cache->apiShopKey($shop->id)));

        $cached = Cache::get($cache->apiShopKey($shop->id));
        $this->assertArrayNotHasKey('popup_ad', $cached);
    }
}
