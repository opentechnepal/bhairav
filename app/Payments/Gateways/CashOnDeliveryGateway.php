<?php

namespace App\Payments\Gateways;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\DTO\PaymentInitiationResult;
use App\Payments\DTO\PaymentVerificationResult;
use Illuminate\Http\Request;

/** Cash on delivery — order is confirmed; payment collected at delivery. */
class CashOnDeliveryGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'cod';
    }

    public function initiate(Order $order): PaymentInitiationResult
    {
        return PaymentInitiationResult::instructions(
            route('orders.show', $order),
        );
    }

    public function verify(Request $request, ?Payment $payment = null): PaymentVerificationResult
    {
        return new PaymentVerificationResult(
            true,
            message: 'Cash on delivery — payment collected on delivery.',
            trusted: true,
        );
    }
}
