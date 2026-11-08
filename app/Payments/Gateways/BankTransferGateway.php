<?php

namespace App\Payments\Gateways;

use App\Models\Order;
use App\Payments\PaymentGateway;
use App\Payments\PaymentResult;

class BankTransferGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'bank_transfer';
    }

    public function initiate(Order $order): PaymentResult
    {
        return new PaymentResult(
            type: 'instructions',
            redirectUrl: route('orders.payment-instructions', $order),
        );
    }

    public function verify(array $payload): bool
    {
        return false;
    }
}
