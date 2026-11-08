<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\Cart;
use App\Models\Order;

/**
 * Thin wrapper around OrderService for checkout flows.
 */
class CheckoutService
{
    public function __construct(
        protected OrderService $orderService,
    ) {}

    public function createOrderFromCart(Cart $cart, array $customer, string $gateway): Order
    {
        try {
            return $this->orderService->createFromCart($cart, [
                ...$customer,
                'payment_method' => $gateway,
                'payment_gateway' => $gateway,
            ]);
        } catch (OrderException $exception) {
            throw new \InvalidArgumentException($exception->getMessage(), 0, $exception);
        }
    }
}
