<?php

namespace App\Support;

use App\Models\Shop;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ShopResolver
{
    private const CACHE_TTL_SECONDS = 3600;

    public function resolveForHost(string $host): Shop
    {
        $host = strtolower($host);

        if ($host !== '' && ! $this->isAppHost($host)) {
            $shopId = Cache::remember(
                self::hostCacheKey($host),
                self::CACHE_TTL_SECONDS,
                function () use ($host): int {
                    $byDomain = Shop::query()
                        ->where('is_active', true)
                        ->whereNotNull('domain')
                        ->whereRaw('LOWER(domain) = ?', [$this->normalizeDomain($host)])
                        ->first();

                    if ($byDomain) {
                        return $byDomain->id;
                    }

                    return $this->resolveDefaultUncached()->id;
                },
            );

            return $this->findCachedShop($shopId);
        }

        return $this->resolveDefault();
    }

    public function resolveDefault(): Shop
    {
        $slug = (string) config('shop.default_slug', 'default');

        $shopId = Cache::remember(
            self::slugCacheKey($slug),
            self::CACHE_TTL_SECONDS,
            fn (): int => $this->resolveDefaultUncached()->id,
        );

        return $this->findCachedShop($shopId);
    }

    public function resolveFromRequest(Request $request): Shop
    {
        return $this->resolveForHost($request->getHost());
    }

    public static function forgetCacheFor(Shop $shop): void
    {
        Cache::forget(self::slugCacheKey((string) $shop->slug));

        if (filled($shop->domain)) {
            Cache::forget(self::hostCacheKey((string) $shop->domain));
        }
    }

    public static function forgetSlugCache(string $slug): void
    {
        Cache::forget(self::slugCacheKey($slug));
    }

    public static function forgetHostCache(string $host): void
    {
        Cache::forget(self::hostCacheKey($host));
    }

    protected function findCachedShop(int $shopId): Shop
    {
        $shop = Shop::query()->find($shopId);

        if ($shop === null) {
            Cache::forget(self::slugCacheKey((string) config('shop.default_slug', 'default')));

            throw (new ModelNotFoundException)->setModel(Shop::class, [$shopId]);
        }

        return $shop;
    }

    protected function resolveDefaultUncached(): Shop
    {
        $slug = (string) config('shop.default_slug', 'default');

        $shop = Shop::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if ($shop) {
            return $shop;
        }

        $fallback = Shop::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($fallback) {
            return $fallback;
        }

        throw (new ModelNotFoundException)->setModel(Shop::class);
    }

    protected function isAppHost(string $host): bool
    {
        $appHost = parse_url(config('app.url'), PHP_URL_HOST);

        if (is_string($appHost) && strtolower($appHost) === $host) {
            return true;
        }

        foreach (['localhost', '127.0.0.1'] as $local) {
            if ($host === $local) {
                return true;
            }
        }

        return false;
    }

    protected function normalizeDomain(string $host): string
    {
        return strtolower(preg_replace('/^www\./', '', $host) ?? $host);
    }

    protected static function slugCacheKey(string $slug): string
    {
        return 'shop.slug.'.strtolower($slug);
    }

    protected static function hostCacheKey(string $host): string
    {
        return 'shop.host.'.strtolower(preg_replace('/^www\./', '', $host) ?? $host);
    }
}
