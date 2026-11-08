<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_robots_txt_uses_app_url_for_sitemap(): void
    {
        URL::forceRootUrl('https://shop.example.com');
        URL::forceScheme('https');

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: https://shop.example.com/sitemap.xml', false)
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Disallow: /parrot', false);
    }

    public function test_sitemap_lists_active_products(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        $product = Product::create([
            'shop_id' => $shop->id,
            'name' => 'SEO Tea',
            'slug' => 'seo-tea',
            'price' => 100,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee(route('products.show', $product->slug), false);
    }

    public function test_product_page_has_canonical_and_json_ld(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        Product::create([
            'shop_id' => $shop->id,
            'name' => 'Canonical Product',
            'slug' => 'canonical-product',
            'description' => 'A great product for testing SEO.',
            'price' => 250,
            'stock_quantity' => 1,
            'is_active' => true,
        ]);

        $response = $this->get('/products/canonical-product');

        $response->assertOk()
            ->assertSee('rel="canonical"', false)
            ->assertSee(route('products.show', 'canonical-product'), false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('Canonical Product', false);
    }

    public function test_cart_page_is_noindex(): void
    {
        $response = $this->get('/cart');

        $response->assertOk()
            ->assertSee('name="robots" content="noindex,nofollow"', false);
    }
}
