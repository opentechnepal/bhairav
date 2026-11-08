<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ShopPage;
use App\Support\ShopContext;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function __invoke(ShopContext $shopContext): Response
    {
        $shop = $shopContext->get();
        $urls = [];

        $urls[] = [
            'loc' => url('/'),
            'lastmod' => $shop->updated_at,
            'changefreq' => 'daily',
            'priority' => '1.0',
        ];

        $urls[] = [
            'loc' => route('products.index'),
            'lastmod' => $shop->updated_at,
            'changefreq' => 'daily',
            'priority' => '0.9',
        ];

        $categories = Category::query()
            ->where('shop_id', $shop->id)
            ->where('is_active', true)
            ->whereHas('products', fn ($q) => $q->where('is_active', true))
            ->get();

        foreach ($categories as $category) {
            $urls[] = [
                'loc' => route('products.index', ['category' => $category->slug]),
                'lastmod' => $category->updated_at,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
        }

        $products = Product::query()
            ->where('shop_id', $shop->id)
            ->where('is_active', true)
            ->orderBy('updated_at', 'desc')
            ->get(['slug', 'updated_at']);

        foreach ($products as $product) {
            $urls[] = [
                'loc' => route('products.show', $product->slug),
                'lastmod' => $product->updated_at,
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];
        }

        if (Schema::hasTable('shop_pages')) {
            $pages = ShopPage::query()
                ->where('shop_id', $shop->id)
                ->where('is_published', true)
                ->get(['slug', 'updated_at']);

            foreach ($pages as $page) {
                $urls[] = [
                    'loc' => route('pages.show', $page->slug),
                    'lastmod' => $page->updated_at,
                    'changefreq' => 'monthly',
                    'priority' => '0.5',
                ];
            }
        }

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }
}
