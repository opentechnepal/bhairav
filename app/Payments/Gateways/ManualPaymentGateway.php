<?php

namespace App\Payments\Gateways;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\DTO\PaymentInitiationResult;
use App\Payments\DTO\PaymentVerificationResult;
use Illuminate\Http\Request;

/** QR / bank transfer: customer pays offline; merchant confirms in admin. */
class ManualPaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'manual';
    }

    public function initiate(Order $order): PaymentInitiationResult
    {
        return PaymentInitiationResult::instructions(
            route('orders.payment-instructions', $order),
        );
    }

    public function verify(Request $request, ?Payment $payment = null): PaymentVerificationResult
    {
        return new PaymentVerificationResult(
            false,
            message: 'Manual payments are confirmed by the merchant.',
        );
    }
}
