<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderShippedNotification;
use App\Notifications\WelcomeNotification;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Support\ShopContext;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class OrderEmailTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaultShop();

        // OrderPlaced is dispatched through defer(); run it inline in tests.
        $this->withoutDefer();
    }

    protected function createOrderForEmail(string $email = 'buyer@example.com'): Order
    {
        $shop = Shop::where('slug', 'default')->first();
        $user = User::factory()->create();
        $product = Product::create([
            'shop_id' => $shop->id,
            'name' => 'Tea',
            'slug' => 'tea',
            'price' => 500,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        app(ShopContext::class)->set($shop);

        $cartService = app(CartService::class);
        $cartService->addProduct($product, 1);

        return app(CheckoutService::class)->createOrderFromCart(
            $cartService->getOrCreateCart(),
            [
                'name' => 'Buyer',
                'email' => $email,
                'phone' => '9800000001',
                'province' => 'Bagmati',
                'district' => 'Kathmandu',
                'street' => 'Thamel',
            ],
            'esewa',
        );
    }

    public function test_registered_event_sends_welcome_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        event(new Registered($user));

        Notification::assertSentTo($user, WelcomeNotification::class);
    }

    public function test_checkout_sends_order_placed_email(): void
    {
        Notification::fake();

        $this->createOrderForEmail('placed@example.com');

        Notification::assertSentOnDemand(
            OrderPlacedNotification::class,
            function ($notification, array $channels, object $notifiable) {
                return ($notifiable->routes['mail'] ?? null) === 'placed@example.com';
            },
        );
    }

    public function test_status_update_sends_email_when_status_changes(): void
    {
        Notification::fake();

        $order = $this->createOrderForEmail('status@example.com');
        $order->update(['status' => OrderStatus::Processing]);
        $order = $order->fresh();

        app(OrderService::class)->updateStatus($order, OrderStatus::Shipped->value);

        Notification::assertSentOnDemand(
            OrderShippedNotification::class,
            function ($notification, array $channels, object $notifiable) {
                return ($notifiable->routes['mail'] ?? null) === 'status@example.com';
            },
        );
    }

    public function test_status_update_skips_email_when_unchanged(): void
    {
        Notification::fake();

        $order = $this->createOrderForEmail('same@example.com');
        $order->update(['status' => OrderStatus::Processing]);
        $order = $order->fresh();

        Notification::fake();

        app(OrderService::class)->updateStatus($order, OrderStatus::Processing);

        Notification::assertNothingSent();
    }
}
