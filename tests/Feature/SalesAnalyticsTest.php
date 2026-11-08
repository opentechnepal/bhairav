<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Services\SalesAnalyticsService;
use App\Support\ShopContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class SalesAnalyticsTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_analytics_returns_expected_totals(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        $product = Product::create([
            'shop_id' => $shop->id,
            'name' => 'Momo',
            'slug' => 'momo',
            'price' => 100,
            'cost_price' => 40,
            'stock_quantity' => 5,
        ]);

        Order::create([
            'shop_id' => $shop->id,
            'status' => OrderStatus::Confirmed,
            'payment_status' => OrderPaymentStatus::Paid,
            'customer_name' => 'A',
            'customer_email' => 'a@test.com',
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'X',
            'subtotal' => 200,
            'shipping_amount' => 0,
            'total' => 200,
            'payment_gateway' => 'cod',
        ]);

        Order::create([
            'shop_id' => $shop->id,
            'status' => OrderStatus::Cancelled,
            'customer_name' => 'B',
            'customer_email' => 'b@test.com',
            'customer_phone' => '9800000001',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Y',
            'subtotal' => 500,
            'shipping_amount' => 0,
            'total' => 500,
            'payment_gateway' => 'cod',
        ]);

        $from = Carbon::now()->subDay();
        $to = Carbon::now()->addDay();

        $summary = SalesAnalyticsService::forShop($shop->id, $from, $to)->summary();

        $this->assertSame(200.0, $summary['revenue']);
        $this->assertSame(1, $summary['order_count']);
        $this->assertSame(200.0, $summary['aov']);
    }
}
