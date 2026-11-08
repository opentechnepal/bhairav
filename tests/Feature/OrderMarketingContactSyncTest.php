<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\MarketingContact;
use App\Models\Order;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class OrderMarketingContactSyncTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_order_creates_marketing_contact(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        Order::create([
            'shop_id' => $shop->id,
            'status' => OrderStatus::Pending,
            'customer_name' => 'Buyer',
            'customer_email' => 'buyer@example.com',
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 20,
            'total' => 120,
            'payment_gateway' => 'cod',
        ]);

        $this->assertDatabaseHas('marketing_contacts', [
            'shop_id' => $shop->id,
            'email' => 'buyer@example.com',
            'subscribed' => true,
        ]);
    }

    public function test_unsubscribed_contact_stays_unsubscribed_on_new_order(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        MarketingContact::create([
            'shop_id' => $shop->id,
            'email' => 'buyer@example.com',
            'subscribed' => false,
            'unsubscribed_at' => now(),
        ]);

        Order::create([
            'shop_id' => $shop->id,
            'status' => OrderStatus::Pending,
            'customer_name' => 'Buyer',
            'customer_email' => 'buyer@example.com',
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 20,
            'total' => 120,
            'payment_gateway' => 'cod',
        ]);

        $this->assertDatabaseHas('marketing_contacts', [
            'email' => 'buyer@example.com',
            'subscribed' => false,
        ]);
    }
}
