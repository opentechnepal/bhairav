<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Shop;
use App\Models\ShopHeroSlide;
use App\Models\ShopPopupAd;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoMediaInstaller
{
    /**
     * Official / retailer product art (demo storefront).
     *
     * @var array<string, string>
     */
    private const PRODUCT_IMAGES = [
        'royal-canin-adult-dog' => 'https://images.unsplash.com/photo-1587300003388-59208cc962c0?auto=format&fit=crop&w=800&h=800&q=80',
        'kong-classic-dog-toy' => 'https://images.unsplash.com/photo-1535294435445-d7249524ef2e?auto=format&fit=crop&w=800&h=800&q=80',
        'whiskas-adult-cat' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=800&h=800&q=80',
        'aquarium-starter-60l' => 'https://images.unsplash.com/photo-1522069169874-c58ec4b76be5?auto=format&fit=crop&w=800&h=800&q=80',
        'bird-cage-medium' => 'https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=800&h=800&q=80',
        'cat-scratching-post' => 'https://images.unsplash.com/photo-1574158622682-e40e69881006?auto=format&fit=crop&w=800&h=800&q=80',
    ];

    /** Pet / companion animal stock photography for products without dedicated art. */
    private const IMAGE_POOL = [
        'https://images.unsplash.com/photo-1587300003388-59208cc962c0?auto=format&fit=crop&w=800&h=800&q=80',
        'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=800&h=800&q=80',
        'https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=800&h=800&q=80',
        'https://images.unsplash.com/photo-1522069169874-c58ec4b76be5?auto=format&fit=crop&w=800&h=800&q=80',
        'https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=800&h=800&q=80',
        'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=800&h=800&q=80',
        'https://images.unsplash.com/photo-1450778869180-41d0601e046e?auto=format&fit=crop&w=800&h=800&q=80',
        'https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?auto=format&fit=crop&w=800&h=800&q=80',
    ];

    /** @var array<string, string> */
    private const CATEGORY_IMAGES = [
        'dog-food' => 'https://images.unsplash.com/photo-1587300003388-59208cc962c0?auto=format&fit=crop&w=600&h=600&q=80',
        'cat-food' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=600&h=600&q=80',
        'toys-accessories' => 'https://images.unsplash.com/photo-1535294435445-d7249524ef2e?auto=format&fit=crop&w=600&h=600&q=80',
        'cages-housing' => 'https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=600&h=600&q=80',
        'grooming' => 'https://images.unsplash.com/photo-1516734212186-a967f81ad0d7?auto=format&fit=crop&w=600&h=600&q=80',
        'aquarium-fish' => 'https://images.unsplash.com/photo-1522069169874-c58ec4b76be5?auto=format&fit=crop&w=600&h=600&q=80',
    ];

    private const SHOP_HERO_IMAGE = 'https://images.unsplash.com/photo-1450778869180-41d0601e046e?auto=format&fit=crop&w=1400&h=900&q=80';

    private const POPUP_AD_IMAGE = 'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=900&h=700&q=80';

    public function installForShop(Shop $shop): void
    {
        $this->installShopLogo($shop);
        $this->installProductImages($shop);
        $this->installCategoryImages($shop);
        $this->installHeroSlides($shop);
        $this->installShopHeroImage($shop);
        $this->installPopupAd($shop);
    }

    private function installShopLogo(Shop $shop): void
    {
        // Intentionally skip shipping a logo — storefront shows LOGO_PLACEHOLDER until designer assets are uploaded in Filament.
        $shop->update([
            'logo_path' => null,
            'favicon_path' => null,
        ]);
    }

    private function installProductImages(Shop $shop): void
    {
        Product::query()
            ->where('shop_id', $shop->id)
            ->where('is_active', true)
            ->each(function (Product $product): void {
                $url = $this->imageForSlug($product->slug);

                $path = $this->productStoragePath($product->slug, $url);
                if (! $this->downloadToPublic($url, $path)) {
                    return;
                }

                $product->images()->delete();

                ProductImage::create([
                    'product_id' => $product->id,
                    'path' => $path,
                    'sort_order' => 0,
                    'is_primary' => true,
                ]);
            });
    }

    private function installCategoryImages(Shop $shop): void
    {
        foreach (self::CATEGORY_IMAGES as $slug => $url) {
            $category = Category::query()
                ->where('shop_id', $shop->id)
                ->where('slug', $slug)
                ->first();

            if ($category === null) {
                continue;
            }

            $path = $this->storagePathForUrl("categories/{$slug}", $url);
            if ($this->downloadToPublic($url, $path)) {
                $category->update(['image' => $path]);
            }
        }
    }

    private function installHeroSlides(Shop $shop): void
    {
        $titles = ['Fresh for your pets', 'Toys & playtime', 'Home aquariums'];

        ShopHeroSlide::query()
            ->where('shop_id', $shop->id)
            ->whereNotIn('title', $titles)
            ->delete();

        $slides = [
            [
                'title' => 'Fresh for your pets',
                'eyebrow' => 'New arrivals',
                'headline' => 'Food & treats they will love',
                'subtitle' => 'Quality dog and cat nutrition delivered across Nepal.',
                'image' => 'https://images.unsplash.com/photo-1587300003388-59208cc962c0?auto=format&fit=crop&w=1400&h=900&q=80',
                'cta_label' => 'Shop pet food',
                'cta_url' => '/products?category=dog-food',
                'secondary_cta_label' => 'Cat food',
                'secondary_cta_url' => '/products?category=cat-food',
                'sort_order' => 30,
            ],
            [
                'title' => 'Toys & playtime',
                'eyebrow' => 'Keep them active',
                'headline' => 'Toys, scratchers & accessories',
                'subtitle' => 'Durable play gear for dogs, cats, and small companions.',
                'image' => 'https://images.unsplash.com/photo-1535294435445-d7249524ef2e?auto=format&fit=crop&w=1400&h=900&q=80',
                'cta_label' => 'Browse toys',
                'cta_url' => '/products?category=toys-accessories',
                'secondary_cta_label' => 'Special offers',
                'secondary_cta_url' => '/products?on_sale=1',
                'sort_order' => 20,
            ],
            [
                'title' => 'Home aquariums',
                'eyebrow' => 'Underwater calm',
                'headline' => 'Starter tanks & fish supplies',
                'subtitle' => 'Everything for a healthy aquarium at home.',
                'image' => 'https://images.unsplash.com/photo-1522069169874-c58ec4b76be5?auto=format&fit=crop&w=1400&h=900&q=80',
                'cta_label' => 'Shop aquarium',
                'cta_url' => '/products?category=aquarium-fish',
                'secondary_cta_label' => 'Grooming',
                'secondary_cta_url' => '/products?category=grooming',
                'sort_order' => 10,
            ],
        ];

        foreach ($slides as $index => $slide) {
            $path = 'hero-slides/'.Str::slug($slide['title']).'.jpg';
            if (! $this->downloadToPublic($slide['image'], $path)) {
                continue;
            }

            ShopHeroSlide::updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'title' => $slide['title'],
                ],
                [
                    'eyebrow' => $slide['eyebrow'],
                    'headline' => $slide['headline'],
                    'subtitle' => $slide['subtitle'],
                    'image_path' => $path,
                    'cta_label' => $slide['cta_label'],
                    'cta_url' => $slide['cta_url'],
                    'secondary_cta_label' => $slide['secondary_cta_label'],
                    'secondary_cta_url' => $slide['secondary_cta_url'],
                    'is_active' => true,
                    'sort_order' => $slide['sort_order'],
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addYear(),
                ],
            );
        }
    }

    private function installShopHeroImage(Shop $shop): void
    {
        $path = 'branding/shop-hero.jpg';
        if ($this->downloadToPublic(self::SHOP_HERO_IMAGE, $path)) {
            $shop->update(['hero_image_path' => $path]);
        }
    }

    private function installPopupAd(Shop $shop): void
    {
        $path = 'popup-ads/weekend-sale.jpg';

        if (! $this->downloadToPublic(self::POPUP_AD_IMAGE, $path)) {
            return;
        }

        ShopPopupAd::updateOrCreate(
            [
                'shop_id' => $shop->id,
                'title' => 'Pet care deals',
            ],
            [
                'image_path' => $path,
                'cta_label' => 'Shop pet deals',
                'cta_url' => '/products?on_sale=1',
                'is_active' => true,
                'sort_order' => 10,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(3),
            ],
        );
    }

    private function imageForSlug(string $slug): string
    {
        if (isset(self::PRODUCT_IMAGES[$slug])) {
            return self::PRODUCT_IMAGES[$slug];
        }

        $index = abs(crc32($slug)) % count(self::IMAGE_POOL);

        return self::IMAGE_POOL[$index];
    }

    private function productStoragePath(string $slug, string $url): string
    {
        return $this->storagePathForUrl("products/{$slug}", $url);
    }

    private function storagePathForUrl(string $basename, string $url): string
    {
        $extension = 'jpg';

        if (preg_match('/\.(webp|png|jpe?g)(\?|$)/i', $url, $matches)) {
            $extension = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        }

        return "{$basename}.{$extension}";
    }

    private function downloadToPublic(string $url, string $path): bool
    {
        try {
            $response = Http::timeout(30)
                ->withOptions(['allow_redirects' => true])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; NepalShop-DemoMedia/1.0)',
                    'Accept' => 'image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
                ])
                ->get($url);

            if (! $response->successful()) {
                return false;
            }

            $directory = dirname($path);
            if ($directory !== '.') {
                Storage::disk('public')->makeDirectory($directory);
            }

            Storage::disk('public')->put($path, $response->body());

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
