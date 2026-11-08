<?php

namespace App\Services;

use App\Models\Shop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

class ShopService
{
    public function __construct(
        protected FileUploadService $fileUploads,
    ) {}

    public function findCached(int $id): Shop
    {
        $cacheKey = "shop.{$id}.branding";

        /** @var Shop|null $cached */
        $cached = Cache::get($cacheKey);

        if ($cached instanceof Shop) {
            return $cached;
        }

        $shop = Shop::query()->findOrFail($id);
        Cache::put($cacheKey, $shop, 3600);

        return $shop;
    }

    public function clearCache(Shop $shop): void
    {
        Cache::forget("shop.{$shop->id}.branding");
    }

    public function updateBranding(Shop $shop, array $data, ?UploadedFile $logo = null, ?UploadedFile $favicon = null): Shop
    {
        if ($logo) {
            $data['logo_path'] = $this->fileUploads->storeImage($logo, "shops/{$shop->id}");
        }
        if ($favicon) {
            $data['favicon_path'] = $this->fileUploads->storeImage($favicon, "shops/{$shop->id}");
        }

        $shop->update($data);
        $this->clearCache($shop);

        return $shop->fresh();
    }
}
