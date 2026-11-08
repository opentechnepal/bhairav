<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Jobs\SendShopPushNotification;
use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\FcmNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class FcmBroadcastTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_estimate_shop_audience_counts_users_with_devices_and_orders(): void
    {
        $shop = Shop::query()->where('slug', 'default')->firstOrFail();
        $user = User::factory()->create();
        UserDevice::create([
            'user_id' => $user->id,
            'fcm_token' => 'token-'.uniqid(),
            'platform' => 'android',
        ]);
        Order::create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
            'order_number' => 'ORD-FCM-001',
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'customer_name' => 'Buyer',
            'customer_email' => $user->email,
            'customer_phone' => '9800000001',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 0,
            'total' => 100,
            'payment_gateway' => 'cod',
        ]);

        $service = app(FcmNotificationService::class);

        $this->assertSame(1, $service->estimateShopAudienceCount($shop->id));
    }

    public function test_recent_audience_excludes_old_orders(): void
    {
        $shop = Shop::query()->where('slug', 'default')->firstOrFail();
        $user = User::factory()->create();
        UserDevice::create([
            'user_id' => $user->id,
            'fcm_token' => 'token-'.uniqid(),
            'platform' => 'android',
        ]);
        $order = Order::create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
            'order_number' => 'ORD-FCM-OLD',
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'customer_name' => 'Buyer',
            'customer_email' => $user->email,
            'customer_phone' => '9800000001',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 0,
            'total' => 100,
            'payment_gateway' => 'cod',
        ]);
        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => now()->subDays(60),
            'updated_at' => now()->subDays(60),
        ]);

        $service = app(FcmNotificationService::class);

        $this->assertSame(0, $service->estimateShopAudienceCount($shop->id, 'recent_customers', 30));
        $this->assertSame(1, $service->estimateShopAudienceCount($shop->id, 'all_devices'));
    }

    public function test_send_shop_push_notification_job_builds_promo_payload(): void
    {
        $shop = Shop::query()->where('slug', 'default')->firstOrFail();

        $job = new SendShopPushNotification(
            shopId: $shop->id,
            title: 'Sale',
            body: 'Tap to shop',
            data: ['type' => 'promo', 'target' => 'featured'],
            audience: 'all_devices',
            recentDays: 14,
        );

        $this->assertSame('promo', $job->data['type']);
        $this->assertSame('featured', $job->data['target']);
    }
}
