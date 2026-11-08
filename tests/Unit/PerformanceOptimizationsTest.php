<?php

namespace Tests\Unit;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Services\CartService;
use App\Support\ShopContext;
use App\Support\ShopResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceOptimizationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_item_count_sums_quantities_without_loading_cart_items(): void
    {
        $shop = Shop::factory()->create();
        $user = User::factory()->create();
        $product = Product::factory()->create(['shop_id' => $shop->id]);

        app(ShopContext::class)->set($shop);
        $this->actingAs($user);

        $cart = Cart::factory()->forUser($user)->create(['shop_id' => $shop->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 100,
        ]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_price' => 100,
        ]);

        $this->assertSame(5, app(CartService::class)->getItemCount());
    }

    public function test_shop_resolver_caches_default_shop_lookup(): void
    {
        config(['shop.default_slug' => 'cached-shop']);

        Shop::factory()->create([
            'slug' => 'cached-shop',
            'name' => 'Cached Shop',
            'is_active' => true,
        ]);

        Cache::flush();

        $resolver = app(ShopResolver::class);
        $resolver->resolveDefault();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $shop = $resolver->resolveDefault();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $cachedShop = $resolver->resolveDefault();

        $this->assertSame($shop->id, $cachedShop->id);
        $this->assertSame('Cached Shop', $cachedShop->name);

        $queries = DB::getQueryLog();
        $this->assertCount(1, $queries);
        $this->assertMatchesRegularExpression('/["`]shops["`]/', $queries[0]['query']);
        $this->assertStringNotContainsString('slug', strtolower($queries[0]['query']));
    }
}
