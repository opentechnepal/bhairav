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

class AccountOrderPagesTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    public function test_orders_list_shows_product_titles(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Chiura 1kg',
            'slug' => 'chiura-1kg',
            'price' => 150,
            'stock_quantity' => 10,
        ]);

        $order = Order::create([
            'shop_id' => $this->shop()->id,
            'user_id' => $user->id,
            'order_number' => 'ORD-TEST123',
            'status' => OrderStatus::Confirmed,
            'payment_status' => OrderPaymentStatus::Pending,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '9812345678',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 150,
            'shipping_amount' => 50,
            'total' => 200,
            'payment_gateway' => 'cod',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 150,
            'line_total' => 150,
        ]);

        $this->actingAs($user)
            ->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('Chiura 1kg', false)
            ->assertSee('ORD-TEST123', false)
            ->assertDontSee('<h1 class="section-title">Order ORD-TEST123</h1>', false);
    }

    public function test_order_detail_shows_product_title_and_cancel_button(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $order = Order::create([
            'shop_id' => $this->shop()->id,
            'user_id' => $user->id,
            'order_number' => 'ORD-CANCELME',
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '9812345678',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 50,
            'total' => 150,
            'payment_gateway' => 'cod',
        ]);

        $order->items()->create([
            'product_name' => 'Everest Tea 500g',
            'quantity' => 2,
            'unit_price' => 50,
            'line_total' => 100,
        ]);

        $this->actingAs($user)
            ->get(route('account.orders.show', $order))
            ->assertOk()
            ->assertSee('Everest Tea 500g × 2', false)
            ->assertSee('ORD-CANCELME', false)
            ->assertSee('Cancel order', false)
            ->assertSee('Changed my mind', false)
            ->assertSee('Confirm cancellation', false);
    }

    public function test_customer_can_cancel_pending_order_from_account(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Cancel Product',
            'slug' => 'cancel-product',
            'price' => 100,
            'stock_quantity' => 1,
        ]);

        $order = Order::create([
            'shop_id' => $this->shop()->id,
            'user_id' => $user->id,
            'order_number' => 'ORD-CANCELWEB',
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '9812345678',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 50,
            'total' => 150,
            'payment_gateway' => 'cod',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 100,
            'line_total' => 100,
        ]);

        $product->decrement('stock_quantity', 1);

        $this->actingAs($user)
            ->post(route('account.orders.cancel', $order), [
                'reason_code' => 'ordered_by_mistake',
                'reason_note' => 'Wrong size selected',
            ])
            ->assertRedirect(route('account.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'status' => OrderStatus::Cancelled->value,
            'note' => 'Cancelled by customer: Ordered by mistake — Wrong size selected',
        ]);
    }

    public function test_customer_cannot_cancel_processing_order_from_account(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $order = Order::create([
            'shop_id' => $this->shop()->id,
            'user_id' => $user->id,
            'order_number' => 'ORD-NOCANCEL',
            'status' => OrderStatus::Processing,
            'payment_status' => OrderPaymentStatus::Paid,
            'customer_name' => $user->name,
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

        $this->actingAs($user)
            ->post(route('account.orders.cancel', $order))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }
}
