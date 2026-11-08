<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\ShopPage;
use App\Models\User;
use App\Payments\Gateways\EsewaGateway;
use App\Payments\Gateways\KhaltiGateway;
use App\Support\RichTextSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_esewa_rejects_unsigned_webhook_when_not_allowed(): void
    {
        config(['payments.allow_unsigned_webhooks' => false, 'payments.esewa.secret_key' => null]);
        $this->app['env'] = 'production';

        $gateway = app(EsewaGateway::class);

        $this->assertFalse($gateway->verifyWebhookSignature(new Request([
            'total_amount' => '100.00',
            'transaction_uuid' => 'uuid-1',
        ])));
    }

    public function test_khalti_rejects_unsigned_webhook_when_not_allowed(): void
    {
        config(['payments.allow_unsigned_webhooks' => false, 'payments.khalti.webhook_secret' => null]);
        $this->app['env'] = 'production';

        $gateway = app(KhaltiGateway::class);

        $this->assertFalse($gateway->verifyWebhookSignature(Request::create('/webhook', 'POST', ['pidx' => 'pidx-1'])));
    }

    public function test_customer_can_view_own_order_via_api(): void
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
            'payment_gateway' => 'esewa',
        ]);

        Payment::create([
            'order_id' => $order->id,
            'gateway' => 'esewa',
            'status' => PaymentStatus::Pending,
            'amount' => 100,
            'transaction_uuid' => 'uuid-own',
        ]);

        $this->actingAsApiUser($user);

        $this->getJson('/api/v1/orders/'.$order->uuid)
            ->assertOk()
            ->assertJsonPath('data.order_number', 'ORD-OWN');
    }

    public function test_api_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'throttle@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'throttle@example.com',
                'password' => 'wrong-password',
            ]);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'throttle@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_esewa_webhook_endpoint_returns_forbidden_for_invalid_signature_in_production(): void
    {
        Http::fake();

        config([
            'payments.allow_unsigned_webhooks' => false,
            'payments.esewa.secret_key' => 'test-secret',
        ]);
        $this->app['env'] = 'production';

        $shop = Shop::first();
        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-WH',
            'status' => OrderStatus::Pending,
            'customer_name' => 'A',
            'customer_email' => 'a@test.com',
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
            'transaction_uuid' => 'webhook-uuid-prod',
        ]);

        $this->postJson('/payments/esewa/webhook', [
            'total_amount' => '100.00',
            'transaction_uuid' => 'webhook-uuid-prod',
            'signed_field_names' => 'total_amount,transaction_uuid',
            'signature' => 'invalid',
        ])->assertForbidden();
    }

    public function test_esewa_failure_does_not_mark_payment_failed_without_trusted_response(): void
    {
        config([
            'payments.allow_unsigned_webhooks' => false,
            'payments.esewa.secret_key' => 'test-secret',
        ]);

        $shop = Shop::first();
        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-FAIL-ATTACK',
            'status' => OrderStatus::Pending,
            'customer_name' => 'A',
            'customer_email' => 'a@test.com',
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 0,
            'total' => 100,
            'payment_gateway' => 'esewa',
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'gateway' => 'esewa',
            'status' => PaymentStatus::Pending,
            'amount' => 100,
            'transaction_uuid' => 'uuid-failure-attack',
        ]);

        $this->get('/payments/esewa/failure?transaction_uuid=uuid-failure-attack')
            ->assertRedirect();

        $this->assertEquals(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertEquals(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_shop_page_body_strips_script_tags_on_save(): void
    {
        $shop = Shop::first();

        $page = ShopPage::create([
            'shop_id' => $shop->id,
            'slug' => 'unsafe-page',
            'title' => 'Unsafe',
            'body' => '<p>Hello</p><script>alert(1)</script>',
            'is_published' => true,
        ]);

        $this->assertStringNotContainsString('<script', $page->fresh()->body);
        $this->assertStringContainsString('Hello', $page->fresh()->body);
    }

    public function test_rich_text_sanitizer_removes_javascript_urls(): void
    {
        $clean = RichTextSanitizer::clean('<a href="javascript:alert(1)">Click</a>');

        $this->assertNotNull($clean);
        $this->assertStringNotContainsString('javascript:', $clean);
    }

    public function test_web_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', [
                'name' => 'User '.$i,
                'email' => "user{$i}@example.com",
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ]);
        }

        $this->post('/register', [
            'name' => 'Blocked User',
            'email' => 'blocked@example.com',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ])->assertStatus(429);
    }
}
