<?php

namespace Tests\Unit;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelFactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_factory_creates_valid_shop(): void
    {
        $shop = Shop::factory()->create();

        $this->assertDatabaseHas('shops', [
            'id' => $shop->id,
            'slug' => $shop->slug,
        ]);
    }

    public function test_product_factory_creates_valid_product(): void
    {
        $product = Product::factory()->create();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'shop_id' => $product->shop_id,
            'slug' => $product->slug,
        ]);
    }

    public function test_cart_factory_creates_valid_cart(): void
    {
        $cart = Cart::factory()->create();

        $this->assertDatabaseHas('carts', [
            'id' => $cart->id,
            'shop_id' => $cart->shop_id,
        ]);
    }

    public function test_order_factory_creates_valid_order(): void
    {
        $order = Order::factory()->create();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_number' => $order->order_number,
        ]);
    }
}
