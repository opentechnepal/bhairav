<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Support\ShopContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_checkout_creates_pending_order(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        $user = User::factory()->create();
        $product = Product::create([
            'shop_id' => $shop->id,
            'name' => 'Phone',
            'slug' => 'phone',
            'price' => 1000,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        app(ShopContext::class)->set($shop);

        $cartService = app(CartService::class);
        $cartService->addProduct($product, 1);

        $order = app(CheckoutService::class)->createOrderFromCart(
            $cartService->getOrCreateCart(),
            [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'phone' => '9800000001',
                'province' => 'Bagmati',
                'district' => 'Kathmandu',
                'street' => 'Thamel',
            ],
            'esewa',
        );

        $this->assertEquals(OrderStatus::Pending, $order->status);
        $this->assertEquals(1100.0, (float) $order->total);
        $this->assertDatabaseHas('order_items', ['product_name' => 'Phone']);
    }
}
