<?php

namespace App\Helpers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Support\SeoData;
use Illuminate\Support\Str;

/**
 * Builds {@see SeoData} for storefront pages (titles, canonicals, robots).
 */
class SeoHelper
{
    public static function forHome(Shop $shop): SeoData
    {
        $description = self::description(
            $shop->meta_description
                ?? $shop->tagline
                ?? "Shop online at {$shop->name}. Fast delivery across Nepal."
        );

        return new SeoData(
            title: $shop->name,
            description: $description,
            robots: 'index,follow',
            canonical: url('/'),
            ogImage: $shop->logoUrl(),
        );
    }

    public static function forProduct(Product $product, Shop $shop): SeoData
    {
        $pageTitle = $product->meta_title ?: $product->name;
        $title = "{$pageTitle} | {$shop->name}";
        $description = self::description(
            $product->meta_description
                ?? $product->description
                ?? "{$product->name} — available at {$shop->name}."
        );

        return new SeoData(
            title: $title,
            description: $description,
            robots: 'index,follow',
            canonical: route('products.show', $product->slug),
            ogType: 'product',
            ogImage: $product->displayImageUrl() ?? $shop->logoUrl() ?? asset('images/bhairav-logo.svg'),
        );
    }

    public static function forProductIndex(Shop $shop, ?Category $category = null): SeoData
    {
        $pageTitle = $category
            ? "{$category->name} | {$shop->name}"
            : "Products | {$shop->name}";

        $description = self::description(
            $category?->description
                ?? $shop->meta_description
                ?? $shop->tagline
                ?? "Browse products at {$shop->name}."
        );

        $canonical = $category
            ? route('products.index', ['category' => $category->slug])
            : route('products.index');

        return new SeoData(
            title: $pageTitle,
            description: $description,
            robots: 'index,follow',
            canonical: $canonical,
            ogImage: $shop->logoUrl(),
        );
    }

    public static function forNoIndex(string $title, string $canonical): SeoData
    {
        return new SeoData(
            title: $title,
            description: '',
            robots: 'noindex,nofollow',
            canonical: $canonical,
        );
    }

    private static function description(?string $text): string
    {
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)) ?? '');

        return Str::limit($plain, 160, '…');
    }
}
