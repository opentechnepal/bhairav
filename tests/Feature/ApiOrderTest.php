<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ApiOrderTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_user_can_list_own_orders(): void
    {
        $user = User::factory()->create();
        $shop = Shop::first();

        Order::create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
            'order_number' => 'ORD-LIST',
            'status' => OrderStatus::Pending,
            'customer_name' => 'Test',
            'customer_email' => $user->email,
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 0,
            'total' => 100,
            'payment_gateway' => 'cod',
        ]);

        $this->actingAsApiUser($user);

        $this->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('data.0.order_number', 'ORD-LIST');
    }

    public function test_user_can_view_own_order(): void
    {
        $user = User::factory()->create();
        $shop = Shop::first();

        $order = Order::create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
            'order_number' => 'ORD-OWN',
            'status' => OrderStatus::Pending,
            'customer_name' => 'Test',
            'customer_email' => $user->email,
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 0,
            'total' => 100,
            'payment_gateway' => 'cod',
        ]);

        $this->actingAsApiUser($user);

        $this->getJson('/api/v1/orders/'.$order->uuid)
            ->assertOk()
            ->assertJsonPath('data.order_number', 'ORD-OWN');
    }

    public function test_user_can_view_own_order_when_user_id_is_stored_as_string(): void
    {
        $user = User::factory()->create();
        $shop = Shop::first();

        $order = Order::create([
            'shop_id' => $shop->id,
            'user_id' => (string) $user->id,
            'order_number' => 'ORD-STRING-ID',
            'status' => OrderStatus::Pending,
            'customer_name' => 'Test',
            'customer_email' => $user->email,
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 0,
            'total' => 100,
            'payment_gateway' => 'cod',
        ]);

        $this->actingAsApiUser($user);

        $this->getJson('/api/v1/orders/'.$order->uuid)
            ->assertOk()
            ->assertJsonPath('data.order_number', 'ORD-STRING-ID');
    }

    public function test_user_cannot_view_another_users_order(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $shop = Shop::first();

        $order = Order::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'order_number' => 'ORD-OTHER',
            'status' => OrderStatus::Pending,
            'customer_name' => 'Owner',
            'customer_email' => $owner->email,
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 0,
            'total' => 100,
            'payment_gateway' => 'esewa',
        ]);

        Payment::create([
            'order_id' => $order->id,
            'gateway' => 'esewa',
            'status' => PaymentStatus::Pending,
            'amount' => 100,
            'transaction_uuid' => 'uuid-other',
        ]);

        $this->actingAsApiUser($other);

        $this->getJson('/api/v1/orders/'.$order->uuid)->assertForbidden();
    }

    public function test_unauthenticated_order_detail_is_rejected(): void
    {
        $shop = Shop::first();

        $order = Order::create([
            'shop_id' => $shop->id,
            'user_id' => User::factory()->create()->id,
            'order_number' => 'ORD-GUEST',
            'status' => OrderStatus::Pending,
            'customer_name' => 'Test',
            'customer_email' => 'guest@example.com',
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 50,
            'shipping_amount' => 0,
            'total' => 50,
            'payment_gateway' => 'cod',
        ]);

        $this->getJson('/api/v1/orders/'.$order->uuid)->assertUnauthorized();
    }
}
