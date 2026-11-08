<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ShippingZone;
use App\Models\Shop;
use App\Payments\Gateways\EsewaGateway;
use App\Payments\Gateways\KhaltiGateway;
use App\Services\OrderService;
use App\Services\PaymentCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_esewa_verify_marks_order_paid_with_amount_binding(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'COMPLETE'], 200),
        ]);

        $shop = Shop::create(['slug' => 'default', 'name' => 'Shop', 'shipping_flat_rate' => 0]);
        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-TEST01',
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
            'transaction_uuid' => 'uuid-test-123',
        ]);

        $gateway = app(EsewaGateway::class);
        $result = $gateway->verify(new Request([
            'total_amount' => '100.00',
            'transaction_uuid' => 'uuid-test-123',
            'transaction_code' => 'TXN123',
        ]), $payment);

        $this->assertTrue($result->success);

        app(OrderService::class)->markAsPaid($order, $payment, $result->payload);

        $order->refresh();
        $this->assertEquals(OrderStatus::Confirmed, $order->status);
        $this->assertEquals(OrderPaymentStatus::Paid, $order->payment_status);
        $this->assertEquals(PaymentStatus::Completed, $payment->fresh()->status);
    }

    public function test_esewa_verify_rejects_amount_mismatch(): void
    {
        $shop = Shop::create(['slug' => 'default', 'name' => 'Shop', 'shipping_flat_rate' => 0]);
        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-MISMATCH',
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
            'transaction_uuid' => 'uuid-test-123',
        ]);

        $result = app(EsewaGateway::class)->verify(new Request([
            'total_amount' => '50.00',
            'transaction_uuid' => 'uuid-test-123',
        ]), $payment);

        $this->assertFalse($result->success);
    }

    public function test_khalti_verify_rejects_order_reference_mismatch(): void
    {
        Http::fake([
            '*' => Http::response([
                'status' => 'Completed',
                'total_amount' => 10000,
                'purchase_order_id' => 'WRONG-ORDER',
            ], 200),
        ]);

        $shop = Shop::create(['slug' => 'default', 'name' => 'Shop', 'shipping_flat_rate' => 0]);
        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-KHALTI',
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
            'payment_gateway' => 'khalti',
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'gateway' => 'khalti',
            'status' => PaymentStatus::Pending,
            'amount' => 100,
            'transaction_ref' => 'pidx-123',
        ]);

        $result = app(KhaltiGateway::class)->verify(new Request(['pidx' => 'pidx-123']), $payment);

        $this->assertFalse($result->success);
    }

    public function test_payment_completion_service_resolves_esewa_payment(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'COMPLETE'], 200),
        ]);

        $shop = Shop::create(['slug' => 'default', 'name' => 'Shop', 'shipping_flat_rate' => 0]);
        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-WEBHOOK',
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
            'transaction_uuid' => 'webhook-uuid',
        ]);

        $result = app(PaymentCompletionService::class)->complete('esewa', new Request([
            'total_amount' => '100.00',
            'transaction_uuid' => 'webhook-uuid',
        ]), fromWebhook: true);

        $this->assertTrue($result['success']);
        $this->assertEquals(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_mark_as_paid_is_idempotent(): void
    {
        $shop = Shop::create(['slug' => 'default', 'name' => 'Shop', 'shipping_flat_rate' => 0]);
        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-TEST02',
            'status' => OrderStatus::Confirmed,
            'payment_status' => OrderPaymentStatus::Paid,
            'customer_name' => 'A',
            'customer_email' => 'a@test.com',
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 50,
            'shipping_amount' => 0,
            'total' => 50,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'gateway' => 'esewa',
            'status' => PaymentStatus::Completed,
            'amount' => 50,
            'paid_at' => now(),
        ]);

        app(OrderService::class)->markAsPaid($order, $payment);
        $this->assertEquals(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_cod_order_lifecycle(): void
    {
        $shop = Shop::create(['slug' => 'default', 'name' => 'Shop', 'shipping_flat_rate' => 0, 'cod_enabled' => true]);
        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'ORD-COD',
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'payment_method' => 'cod',
            'customer_name' => 'A',
            'customer_email' => 'a@test.com',
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 500,
            'shipping_amount' => 80,
            'total' => 580,
            'payment_gateway' => 'cod',
        ]);

        Payment::create([
            'order_id' => $order->id,
            'gateway' => 'cod',
            'status' => PaymentStatus::Pending,
            'amount' => 580,
        ]);

        $orderService = app(OrderService::class);
        $orderService->confirmCod($order);
        $this->assertEquals(OrderStatus::Confirmed, $order->fresh()->status);

        $orderService->collectCod($order->fresh());
        $this->assertEquals(OrderStatus::Processing, $order->fresh()->status);
        $this->assertEquals(OrderPaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertEquals(PaymentStatus::Completed, $order->fresh()->payment->status);
    }

    public function test_zone_shipping_rate_lookup(): void
    {
        $shop = Shop::create(['slug' => 'default', 'name' => 'Shop', 'shipping_flat_rate' => 120]);
        ShippingZone::create(['shop_id' => $shop->id, 'name' => 'Valley', 'province' => 'Bagmati', 'district' => 'Kathmandu', 'rate' => 80]);
        ShippingZone::create(['shop_id' => $shop->id, 'name' => 'Default', 'province' => null, 'district' => null, 'rate' => 250]);

        $service = app(OrderService::class);

        $this->assertEquals(80.0, $service->shippingRateFor($shop, 'Bagmati', 'Kathmandu'));
        $this->assertEquals(250.0, $service->shippingRateFor($shop, 'Koshi', 'Jhapa'));
    }
}
