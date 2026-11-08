<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ApiOrderCancelTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    public function test_owner_can_cancel_pending_order_and_restore_stock(): void
    {
        $user = User::factory()->create();
        $this->actingAsApiUser($user);

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Cancel Product',
            'slug' => 'cancel-product',
            'price' => 100,
            'stock_quantity' => 3,
        ]);

        $order = Order::create([
            'shop_id' => $this->shop()->id,
            'user_id' => $user->id,
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'customer_name' => 'Test',
            'customer_email' => $user->email,
            'customer_phone' => '9812345678',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 50,
            'total' => 150,
            'payment_gateway' => 'esewa',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price' => 100,
            'line_total' => 200,
        ]);

        $product->decrement('stock_quantity', 2);

        $this->postJson('/api/v1/orders/'.$order->uuid.'/cancel', [
            'reason_code' => 'delivery_too_slow',
            'reason_note' => 'Need it sooner',
        ])
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'status' => OrderStatus::Cancelled->value,
            'note' => 'Cancelled by customer: Delivery is taking too long — Need it sooner',
        ]);

        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_cannot_cancel_paid_order(): void
    {
        $user = User::factory()->create();
        $this->actingAsApiUser($user);

        $order = Order::create([
            'shop_id' => $this->shop()->id,
            'user_id' => $user->id,
            'status' => OrderStatus::Processing,
            'payment_status' => OrderPaymentStatus::Paid,
            'customer_name' => 'Test',
            'customer_email' => $user->email,
            'customer_phone' => '9812345678',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 50,
            'total' => 150,
            'payment_gateway' => 'esewa',
        ]);

        $this->postJson('/api/v1/orders/'.$order->uuid.'/cancel')
            ->assertStatus(422);
    }
}
