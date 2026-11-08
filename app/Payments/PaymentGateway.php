<?php

namespace App\Payments;

use App\Models\Order;

/**
 * Contract for payment gateway integrations (Stripe, PayPal, etc.).
 */
interface PaymentGateway
{
    public function name(): string;

    public function initiate(Order $order): PaymentResult;

    public function verify(array $payload): bool;
}
