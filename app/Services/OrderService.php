<?php

namespace App\Services;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderCancelled;
use App\Events\OrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Exceptions\OrderException;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\User;
use App\Support\ShopContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        protected ShopContext $shopContext,
        protected CartService $cartService,
        protected FcmNotificationService $fcm,
    ) {}

    /**
     * @param  array<string, mixed>  $checkoutData
     */
    public function createFromCart(Cart $cart, array $checkoutData): Order
    {
        $cart->load('items.product', 'items.variant', 'coupon');

        if ($cart->items->isEmpty()) {
            throw OrderException::emptyCart();
        }

        $shop = $this->shopContext->get();
        $shippingAddress = $this->resolveShippingAddress($checkoutData);
        $billingAddress = $checkoutData['billing_address'] ?? null;
        $paymentMethod = $checkoutData['payment_method'] ?? $checkoutData['payment_gateway'] ?? 'cod';

        $shippingCost = $this->shippingRateFor(
            $shop,
            $shippingAddress['province'] ?? $shippingAddress['state'] ?? '',
            $shippingAddress['district'] ?? '',
        );

        $summary = $this->cartService->getCartSummary($cart, $shippingCost);

        $order = DB::transaction(function () use (
            $cart, $checkoutData, $shop, $shippingAddress, $billingAddress,
            $paymentMethod, $summary,
        ) {
            $this->validateAndDeductStock($cart);

            $paymentStatus = in_array($paymentMethod, ['cod', 'cash_on_delivery', 'bank_transfer', 'manual'], true)
                ? OrderPaymentStatus::Pending
                : OrderPaymentStatus::Pending;

            $order = Order::create([
                'shop_id' => $shop->id,
                'user_id' => Auth::id(),
                'coupon_id' => $cart->coupon_id,
                'status' => OrderStatus::Pending,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod,
                'payment_gateway' => $paymentMethod,
                'customer_name' => $shippingAddress['name'] ?? trim(($shippingAddress['first_name'] ?? '').' '.($shippingAddress['last_name'] ?? '')),
                'customer_email' => $shippingAddress['email'] ?? Auth::user()?->email ?? '',
                'customer_phone' => $shippingAddress['phone'] ?? '',
                'shipping_province' => $shippingAddress['province'] ?? $shippingAddress['state'] ?? '',
                'shipping_district' => $shippingAddress['district'] ?? '',
                'shipping_municipality' => $shippingAddress['municipality'] ?? $shippingAddress['city'] ?? null,
                'shipping_ward' => $shippingAddress['ward'] ?? null,
                'shipping_street' => $shippingAddress['street'] ?? $shippingAddress['address_line_1'] ?? '',
                'shipping_address' => $shippingAddress,
                'billing_address' => $billingAddress,
                'subtotal' => $summary['subtotal'],
                'discount_amount' => $summary['discount_amount'],
                'shipping_amount' => $summary['shipping_cost'],
                'tax_amount' => $summary['tax_amount'],
                'total' => $summary['total'],
                'notes' => $checkoutData['notes'] ?? null,
            ]);

            foreach ($cart->items as $item) {
                $lineSubtotal = round((float) $item->unit_price * $item->quantity, 2);

                $order->items()->create([
                    'product_id' => $item->product_id,
                    'variant_id' => $item->product_variant_id,
                    'product_name' => $item->product->name,
                    'variant_name' => $item->variant?->name,
                    'variant_label' => $item->variant?->name,
                    'sku' => $item->variant?->sku ?? $item->product->sku,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $lineSubtotal,
                    'line_total' => $lineSubtotal,
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'gateway' => $paymentMethod,
                'status' => PaymentStatus::Pending,
                'amount' => $summary['total'],
                'transaction_uuid' => in_array($paymentMethod, ['cod', 'cash_on_delivery', 'bank_transfer', 'manual'], true)
                    ? null
                    : Str::uuid()->toString(),
            ]);

            if ($cart->coupon) {
                $cart->coupon->increment('used_count');
            }

            $this->cartService->clearCart();

            return $order->load(['items', 'payment', 'shop', 'user']);
        });

        defer(fn () => OrderPlaced::dispatch($order));

        return $order;
    }

    public function updateStatus(Order $order, OrderStatus|string $status, ?string $note = null, ?User $changedBy = null): Order
    {
        $newStatus = $status instanceof OrderStatus ? $status : OrderStatus::from($status);
        $previousStatus = $order->status;

        if ($previousStatus === $newStatus) {
            return $order;
        }

        if (! $previousStatus->canTransitionTo($newStatus)) {
            throw OrderException::invalidStatusTransition($previousStatus->value, $newStatus->value);
        }

        $order = DB::transaction(function () use ($order, $newStatus, $note, $changedBy) {
            $timestamps = match ($newStatus) {
                OrderStatus::Shipped => ['shipped_at' => now()],
                OrderStatus::Delivered => ['delivered_at' => now()],
                OrderStatus::Cancelled => ['cancelled_at' => now()],
                default => [],
            };

            $order->update(array_merge(['status' => $newStatus], $timestamps));

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $newStatus->value,
                'note' => $note,
                'changed_by' => $changedBy?->id,
                'created_at' => now(),
            ]);

            return $order->fresh(['items', 'shop', 'user', 'statusHistory']);
        });

        OrderStatusUpdated::dispatch($order, $previousStatus, $note, $changedBy);

        if ($order->user) {
            $this->fcm->sendToUser(
                $order->user,
                'Order '.$order->order_number,
                'Status updated: '.$order->status->customerLabel(),
                [
                    'type' => 'order_status',
                    'order_number' => $order->order_number,
                    'order_uuid' => $order->uuid,
                    'status' => $order->status->value,
                ],
            );
        }

        return $order;
    }

    public function cancel(Order $order, string $reason, ?User $cancelledBy = null): Order
    {
        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed], true)) {
            throw OrderException::cannotCancel($order->status->value);
        }

        $previousStatus = $order->status;

        $order = DB::transaction(function () use ($order, $reason, $cancelledBy) {
            $order->load('items.product', 'items.variant');

            foreach ($order->items as $item) {
                $this->restoreStock($item);
            }

            $updates = [
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ];

            if ($order->payment_status === OrderPaymentStatus::Paid) {
                $updates['payment_status'] = OrderPaymentStatus::Refunded;
                $updates['admin_notes'] = trim(
                    ($order->admin_notes ? $order->admin_notes."\n\n" : '')
                    .'[Auto] Payment marked refunded — process manual refund. Reason: '.$reason,
                );
            }

            $order->update($updates);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => OrderStatus::Cancelled->value,
                'note' => $reason,
                'changed_by' => $cancelledBy?->id,
                'created_at' => now(),
            ]);

            if ($order->payment && $order->payment->status === PaymentStatus::Pending) {
                $order->payment->update(['status' => PaymentStatus::Failed]);
            }

            return $order->fresh(['items', 'payment', 'shop', 'user']);
        });

        OrderCancelled::dispatch($order, $reason);
        OrderStatusUpdated::dispatch($order, $previousStatus, $reason, $cancelledBy);

        return $order;
    }

    public function cancelByCustomer(Order $order, ?string $reason = null): Order
    {
        /** @var User|null $cancelledBy */
        $cancelledBy = Auth::user();

        return $this->cancel($order, $reason ?? 'Cancelled by customer', $cancelledBy);
    }

    public function markAsPaid(Order $order, Payment $payment, array $payload = []): Order
    {
        if ($order->isPaid()) {
            return $order;
        }

        $previousStatus = $order->status;

        $order = DB::transaction(function () use ($order, $payment, $payload) {
            $payment->update([
                'status' => PaymentStatus::Completed,
                'payload' => array_merge($payment->payload ?? [], $payload),
                'paid_at' => now(),
            ]);

            $updates = ['payment_status' => OrderPaymentStatus::Paid];

            if ($order->status === OrderStatus::Pending) {
                $updates['status'] = OrderStatus::Confirmed;
            }

            $order->update($updates);

            if (isset($updates['status'])) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => OrderStatus::Confirmed->value,
                    'note' => 'Payment received',
                    'changed_by' => null,
                    'created_at' => now(),
                ]);
            }

            return $order->fresh();
        });

        if ($previousStatus !== $order->status) {
            OrderStatusUpdated::dispatch($order, $previousStatus, 'Payment received');
        }

        return $order;
    }

    public function confirmManualPayment(Order $order): Order
    {
        if (! $order->isManualPayment() || $order->payment_status !== OrderPaymentStatus::Pending) {
            throw new \InvalidArgumentException('Order is not awaiting manual payment confirmation.');
        }

        if ($order->payment) {
            $order->payment->update([
                'status' => PaymentStatus::Completed,
                'paid_at' => now(),
            ]);
        }

        $order->update(['payment_status' => OrderPaymentStatus::Paid]);

        return $this->updateStatus($order->fresh(), OrderStatus::Confirmed->value, 'Manual payment confirmed');
    }

    public function confirmCod(Order $order): Order
    {
        if (! $order->isCod() || $order->status !== OrderStatus::Pending) {
            throw new \InvalidArgumentException('Order is not awaiting COD confirmation.');
        }

        return $this->updateStatus($order, OrderStatus::Confirmed->value, 'COD order confirmed');
    }

    public function collectCod(Order $order): Order
    {
        if (! $order->isCod() || $order->status !== OrderStatus::Confirmed) {
            throw new \InvalidArgumentException('Order is not awaiting COD collection.');
        }

        $order = DB::transaction(function () use ($order) {
            $order->update(['payment_status' => OrderPaymentStatus::Paid]);

            if ($order->payment) {
                $order->payment->update([
                    'status' => PaymentStatus::Completed,
                    'paid_at' => now(),
                ]);
            }

            return $order->fresh();
        });

        return $this->updateStatus($order, OrderStatus::Processing->value, 'Cash collected on delivery');
    }

    public function addAdminNote(Order $order, string $note): Order
    {
        $order->update([
            'admin_notes' => trim(($order->admin_notes ? $order->admin_notes."\n\n" : '').$note),
        ]);

        return $order->fresh();
    }

    protected function validateAndDeductStock(Cart $cart): void
    {
        foreach ($cart->items as $item) {
            $product = $item->product;
            $variant = $item->variant;
            $quantity = $item->quantity;

            if ($variant) {
                $updated = DB::table('product_variants')
                    ->where('id', $variant->id)
                    ->where('stock_quantity', '>=', $quantity)
                    ->update(['stock_quantity' => DB::raw('stock_quantity - '.$quantity)]);

                if (! $updated) {
                    $available = (int) DB::table('product_variants')->where('id', $variant->id)->value('stock_quantity');
                    throw OrderException::insufficientStock($product->name.' ('.$variant->name.')', $quantity, $available);
                }

                continue;
            }

            if ($product->variants()->where('is_active', true)->exists()) {
                throw OrderException::insufficientStock($product->name, $quantity, 0);
            }

            $updated = DB::table('products')
                ->where('id', $product->id)
                ->where('stock_quantity', '>=', $quantity)
                ->update(['stock_quantity' => DB::raw('stock_quantity - '.$quantity)]);

            if (! $updated) {
                $available = (int) DB::table('products')->where('id', $product->id)->value('stock_quantity');
                throw OrderException::insufficientStock($product->name, $quantity, $available);
            }
        }
    }

    protected function restoreStock(OrderItem $item): void
    {
        if ($item->variant_id) {
            ProductVariant::query()->where('id', $item->variant_id)->increment('stock_quantity', $item->quantity);

            return;
        }

        if ($item->product_id) {
            Product::query()->where('id', $item->product_id)->increment('stock_quantity', $item->quantity);
        }
    }

    /**
     * @param  array<string, mixed>  $checkoutData
     * @return array<string, mixed>
     */
    protected function resolveShippingAddress(array $checkoutData): array
    {
        if (! empty($checkoutData['shipping_address']) && is_array($checkoutData['shipping_address'])) {
            return $checkoutData['shipping_address'];
        }

        if (! empty($checkoutData['shipping_address_id']) && Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            $address = $user->addresses()->findOrFail($checkoutData['shipping_address_id']);

            return $address->toSnapshot($user->email);
        }

        if (! empty($checkoutData['address_id']) && Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            $address = $user->addresses()->findOrFail($checkoutData['address_id']);

            return $address->toSnapshot($user->email);
        }

        return [
            'name' => $checkoutData['name'] ?? '',
            'email' => $checkoutData['email'] ?? Auth::user()?->email ?? '',
            'phone' => $checkoutData['phone'] ?? '',
            'province' => $checkoutData['province'] ?? '',
            'district' => $checkoutData['district'] ?? '',
            'municipality' => $checkoutData['municipality'] ?? null,
            'ward' => $checkoutData['ward'] ?? null,
            'street' => $checkoutData['street'] ?? '',
            'address_line_1' => $checkoutData['street'] ?? $checkoutData['address_line_1'] ?? '',
            'city' => $checkoutData['municipality'] ?? $checkoutData['city'] ?? null,
            'state' => $checkoutData['province'] ?? $checkoutData['state'] ?? '',
            'country_code' => $checkoutData['country_code'] ?? 'NP',
        ];
    }

    public function shippingRateFor(Shop $shop, string $province, string $district): float
    {
        $zone = $shop->shippingZones()
            ->where('district', $district)
            ->first();

        if ($zone) {
            return (float) $zone->rate;
        }

        $zone = $shop->shippingZones()
            ->where('province', $province)
            ->whereNull('district')
            ->first();

        if ($zone) {
            return (float) $zone->rate;
        }

        $zone = $shop->shippingZones()
            ->whereNull('province')
            ->whereNull('district')
            ->first();

        if ($zone) {
            return (float) $zone->rate;
        }

        return (float) $shop->shipping_flat_rate;
    }
}
