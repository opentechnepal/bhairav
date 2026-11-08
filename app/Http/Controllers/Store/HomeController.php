<?php

namespace App\Http\Controllers\Store;

use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ShopHeroSlide;
use App\Models\ShopPopupAd;
use App\Services\CatalogCacheService;
use App\Support\ShopContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function __invoke(ShopContext $shopContext, CatalogCacheService $catalogCache)
    {
        $shop = $shopContext->get();
        $shopId = $shop->id;
        $cacheTtl = $catalogCache->homepageTtl();

        $catalogRelations = [
            'images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order'),
            'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            'category',
        ];

        $featured = $this->cachedProductList($shopId, $catalogCache->homepageProductListKey($shopId, 'featured'), $cacheTtl, function () use ($shopId, $catalogRelations) {
            return Product::where('shop_id', $shopId)
                ->where('is_active', true)
                ->where('is_featured', true)
                ->withCount('variants')
                ->with($catalogRelations)
                ->limit(8)
                ->get();
        });

        $saleProducts = $this->cachedProductList($shopId, $catalogCache->homepageProductListKey($shopId, 'sale'), $cacheTtl, function () use ($shopId, $catalogRelations) {
            return Product::where('shop_id', $shopId)
                ->where('is_active', true)
                ->onSale()
                ->withCount('variants')
                ->with($catalogRelations)
                ->orderByRaw('(compare_price - price) desc')
                ->limit(8)
                ->get();
        });

        $latest = $this->cachedProductList($shopId, $catalogCache->homepageProductListKey($shopId, 'latest'), $cacheTtl, function () use ($shopId, $catalogRelations) {
            return Product::where('shop_id', $shopId)
                ->where('is_active', true)
                ->withCount('variants')
                ->with($catalogRelations)
                ->latest()
                ->limit(8)
                ->get();
        });

        $heroSlides = Cache::remember($catalogCache->homepageHeroSlidesKey($shopId), $cacheTtl * 2, function () use ($shopId) {
            return ShopHeroSlide::activeForShop($shopId)->toArray();
        });
        /** @var list<array> $heroSlides */
        if (is_array($heroSlides) && ! empty($heroSlides)) {
            $heroSlides = ShopHeroSlide::hydrate($heroSlides);
        } else {
            $heroSlides = new Collection;
        }

        $popupAd = ShopPopupAd::currentForShopIfUnseen($shop->id);

        $seo = SeoHelper::forHome($shop);

        return view('store.home', compact('featured', 'saleProducts', 'latest', 'heroSlides', 'popupAd', 'seo'));
    }

    /**
     * Cache product lists as ID arrays to avoid serializing Eloquent models
     * with the database cache driver. Re-hydrates with eager loading on hit.
     *
     * @param  callable(): Collection  $query
     */
    protected function cachedProductList(int $shopId, string $cacheKey, int $ttl, callable $query): Collection
    {
        /** @var list<int>|null $ids */
        $ids = Cache::get($cacheKey);

        if ($ids !== null) {
            if ($ids === []) {
                return new Collection;
            }

            $products = Product::query()
                ->where('shop_id', $shopId)
                ->whereIn('id', $ids)
                ->where('is_active', true)
                ->withCount('variants')
                ->with([
                    'images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order'),
                    'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                    'category',
                ])
                ->get();

            return $products
                ->sortBy(fn (Product $product) => array_search($product->id, $ids, true))
                ->values();
        }

        $products = $query();
        Cache::put($cacheKey, $products->pluck('id')->toArray(), $ttl);

        return $products;
    }
}
