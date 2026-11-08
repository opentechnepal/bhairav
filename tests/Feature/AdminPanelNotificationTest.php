<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Events\OrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Models\Order;
use App\Models\Shop;
use App\Models\ShopUser;
use App\Models\User;
use App\Notifications\AdminOrderAlertNotification;
use App\Services\AdminPanelNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class AdminPanelNotificationTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaultShop();

        Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::create(['name' => 'merchant', 'guard_name' => 'web']);
        Role::create(['name' => 'marketing', 'guard_name' => 'web']);
    }

    protected function shopAdmin(): User
    {
        $shop = Shop::where('slug', 'default')->first();

        $admin = User::factory()->create([
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('super_admin');

        ShopUser::create([
            'shop_id' => $shop->id,
            'user_id' => $admin->id,
            'role' => 'super_admin',
        ]);

        return $admin;
    }

    protected function merchantForShop(): User
    {
        $shop = Shop::where('slug', 'default')->first();

        $merchant = User::factory()->create(['email_verified_at' => now()]);
        $merchant->assignRole('merchant');

        ShopUser::create([
            'shop_id' => $shop->id,
            'user_id' => $merchant->id,
            'role' => 'merchant',
        ]);

        return $merchant;
    }

    protected function marketingUser(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('marketing');

        return $user;
    }

    protected function makeOrder(array $overrides = []): Order
    {
        $shop = Shop::where('slug', 'default')->first();

        return Order::create(array_merge([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-'.fake()->unique()->numerify('####'),
            'status' => OrderStatus::Pending,
            'customer_name' => 'Ramesh Thapa',
            'customer_email' => 'customer@example.test',
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Thamel',
            'subtotal' => 1500,
            'shipping_amount' => 0,
            'total' => 1500,
            'payment_method' => 'esewa',
        ], $overrides));
    }

    public function test_new_order_notifies_shop_admin_and_merchant(): void
    {
        Notification::fake();

        $admin = $this->shopAdmin();
        $merchant = $this->merchantForShop();
        $marketing = $this->marketingUser();
        $order = $this->makeOrder();

        app(AdminPanelNotificationService::class)->notifyNewOrder($order);

        Notification::assertSentTo($admin, AdminOrderAlertNotification::class);
        Notification::assertSentTo($merchant, AdminOrderAlertNotification::class);
        Notification::assertNotSentTo($marketing, AdminOrderAlertNotification::class);
    }

    public function test_order_placed_event_notifies_staff(): void
    {
        Notification::fake();

        $this->shopAdmin();
        $order = $this->makeOrder();

        OrderPlaced::dispatch($order);

        Notification::assertSentTo(
            User::role('super_admin')->first(),
            AdminOrderAlertNotification::class,
        );
    }

    public function test_customer_cancel_notifies_staff(): void
    {
        Notification::fake();

        $admin = $this->shopAdmin();
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $order = $this->makeOrder(['user_id' => $customer->id, 'status' => OrderStatus::Cancelled]);

        OrderStatusUpdated::dispatch(
            $order,
            OrderStatus::Pending,
            'Cancelled by customer',
            $customer,
        );

        Notification::assertSentTo($admin, AdminOrderAlertNotification::class);
    }

    public function test_admin_status_change_does_not_notify_staff(): void
    {
        Notification::fake();

        $admin = $this->shopAdmin();
        $order = $this->makeOrder(['status' => OrderStatus::Confirmed]);

        OrderStatusUpdated::dispatch(
            $order,
            OrderStatus::Pending,
            'COD order confirmed',
            $admin,
        );

        Notification::assertNotSentTo($admin, AdminOrderAlertNotification::class);
    }

    public function test_online_payment_notifies_staff(): void
    {
        Notification::fake();

        $admin = $this->shopAdmin();
        $order = $this->makeOrder(['status' => OrderStatus::Confirmed, 'payment_method' => 'khalti']);

        OrderStatusUpdated::dispatch(
            $order,
            OrderStatus::Pending,
            'Payment received',
            null,
        );

        Notification::assertSentTo($admin, AdminOrderAlertNotification::class);
    }

    public function test_notification_view_url_uses_app_url_not_request_host(): void
    {
        config(['app.url' => 'http://127.0.0.1:8001']);

        $admin = $this->shopAdmin();
        $order = $this->makeOrder();

        $notification = new AdminOrderAlertNotification(
            title: 'New order',
            body: 'Test',
            icon: 'heroicon-o-shopping-bag',
            color: 'success',
            order: $order,
        );

        $payload = $notification->toDatabase($admin);
        $viewUrl = $payload['actions'][0]['url'] ?? '';

        $this->assertStringStartsWith('http://127.0.0.1:8001/admin/orders/', $viewUrl);
        $this->assertStringNotContainsString('10.0.2.2', $viewUrl);
    }
}
