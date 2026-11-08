<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ApiCheckoutTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    public function test_checkout_creates_cod_order(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Checkout Item',
            'slug' => 'checkout-item',
            'price' => 1000,
            'stock_quantity' => 5,
        ]);

        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertOk();

        $response = $this->postJson('/api/v1/checkout', [
            'name' => 'Test User',
            'email' => 'checkout@example.com',
            'phone' => '9800000001',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Thamel',
            'payment_gateway' => 'cod',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', OrderStatus::Pending->value)
            ->assertJsonPath('data.payment_method', 'cod');

        $this->assertDatabaseHas('orders', [
            'customer_email' => 'checkout@example.com',
            'payment_gateway' => 'cod',
        ]);
        $this->assertDatabaseHas('order_items', ['product_name' => 'Checkout Item']);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_checkout_empty_cart_returns_422(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        $this->postJson('/api/v1/checkout', [
            'name' => 'Test User',
            'email' => 'empty@example.com',
            'phone' => '9800000002',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Thamel',
            'payment_gateway' => 'cod',
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.checkout.0', 'Cart is empty.');
    }
}
