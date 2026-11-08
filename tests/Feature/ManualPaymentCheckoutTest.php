<?php

namespace Tests\Feature;

use App\Enums\ManualPaymentMethodType;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopManualPaymentMethod;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ManualPaymentCheckoutTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function shop(): Shop
    {
        return Shop::where('slug', 'default')->firstOrFail();
    }

    protected function enableManualPayment(Shop $shop, array $overrides = []): void
    {
        $shop->update(array_merge([
            'manual_payment_enabled' => true,
            'manual_payment_label' => 'Pay via QR / Bank transfer',
        ], $overrides));

        ShopManualPaymentMethod::create([
            'shop_id' => $shop->id,
            'type' => ManualPaymentMethodType::Bank,
            'label' => 'NIC Asia Bank',
            'is_enabled' => true,
            'bank_name' => 'Test Bank',
            'account_name' => 'Nepal Shop',
            'account_number' => '1234567890',
            'sort_order' => 0,
        ]);
    }

    public function test_checkout_with_manual_creates_pending_manual_payment_order(): void
    {
        $this->actingAsApiUser(User::factory()->create());
        $this->enableManualPayment($this->shop());

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Manual Pay Item',
            'slug' => 'manual-pay-item',
            'price' => 500,
            'stock_quantity' => 3,
        ]);

        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertOk();

        $response = $this->postJson('/api/v1/checkout', [
            'name' => 'Manual Payer',
            'email' => 'manual@example.com',
            'phone' => '9800000010',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Thamel',
            'payment_gateway' => 'manual',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', OrderStatus::Pending->value)
            ->assertJsonPath('data.payment_method', 'manual')
            ->assertJsonPath('meta.payment.type', 'manual')
            ->assertJsonPath('meta.payment.methods.0.bank.bank_name', 'Test Bank');

        $this->assertDatabaseHas('orders', [
            'customer_email' => 'manual@example.com',
            'status' => OrderStatus::Pending->value,
            'payment_gateway' => 'manual',
        ]);
    }

    public function test_esewa_wallet_method_enables_manual_checkout(): void
    {
        $this->actingAsApiUser(User::factory()->create());
        $shop = $this->shop();
        $shop->update(['manual_payment_enabled' => true]);

        ShopManualPaymentMethod::create([
            'shop_id' => $shop->id,
            'type' => ManualPaymentMethodType::Esewa,
            'label' => 'Shop eSewa',
            'is_enabled' => true,
            'wallet_id' => '9801111111',
            'sort_order' => 0,
        ]);

        $product = Product::create([
            'shop_id' => $shop->id,
            'name' => 'Esewa Item',
            'slug' => 'esewa-item',
            'price' => 300,
            'stock_quantity' => 2,
        ]);

        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->postJson('/api/v1/checkout', [
            'name' => 'Esewa Payer',
            'email' => 'esewa@example.com',
            'phone' => '9800000020',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Thamel',
            'payment_gateway' => 'manual',
        ])
            ->assertCreated()
            ->assertJsonPath('meta.payment.methods.0.wallet_id', '9801111111')
            ->assertJsonPath('meta.payment.methods.0.type', 'esewa');
    }

    public function test_merchant_can_confirm_manual_payment(): void
    {
        $this->actingAsApiUser(User::factory()->create());
        $this->enableManualPayment($this->shop());

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'Confirm Item',
            'slug' => 'confirm-item',
            'price' => 200,
            'stock_quantity' => 1,
        ]);

        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $orderUuid = $this->postJson('/api/v1/checkout', [
            'name' => 'Confirm Payer',
            'email' => 'confirm@example.com',
            'phone' => '9800000011',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Thamel',
            'payment_gateway' => 'manual',
        ])->json('data.uuid');

        $order = Order::where('uuid', $orderUuid)->firstOrFail();

        app(OrderService::class)->confirmManualPayment($order);

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(OrderPaymentStatus::Paid, $order->payment_status);
        $this->assertSame(PaymentStatus::Completed, $order->payment->status);
    }

    public function test_manual_not_available_without_configured_method(): void
    {
        $this->actingAsApiUser(User::factory()->create());

        $this->shop()->update([
            'manual_payment_enabled' => true,
        ]);

        $product = Product::create([
            'shop_id' => $this->shop()->id,
            'name' => 'No Manual',
            'slug' => 'no-manual',
            'price' => 100,
            'stock_quantity' => 1,
        ]);

        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->postJson('/api/v1/checkout', [
            'name' => 'Test',
            'email' => 'nom@example.com',
            'phone' => '9800000012',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'street' => 'Thamel',
            'payment_gateway' => 'manual',
        ])->assertStatus(422);
    }
}
