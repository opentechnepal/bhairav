<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Support\ShopResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolves_configured_default_slug(): void
    {
        Shop::create([
            'slug' => 'default',
            'name' => 'Default Shop',
            'is_active' => true,
            'shipping_flat_rate' => 100,
        ]);

        $shop = app(ShopResolver::class)->resolveDefault();

        $this->assertSame('default', $shop->slug);
    }

    public function test_falls_back_to_first_active_shop_when_default_slug_missing(): void
    {
        Shop::create([
            'slug' => 'nepal-shop',
            'name' => 'Nepal Shop',
            'is_active' => true,
            'shipping_flat_rate' => 100,
        ]);

        $shop = app(ShopResolver::class)->resolveDefault();

        $this->assertSame('nepal-shop', $shop->slug);
    }

    public function test_storefront_home_loads_with_non_default_slug(): void
    {
        Shop::create([
            'slug' => 'nepal-shop',
            'name' => 'Nepal Shop',
            'is_active' => true,
            'shipping_flat_rate' => 100,
        ]);

        $this->get('/')->assertOk();
    }
}
