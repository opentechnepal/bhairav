<?php

namespace App\Payments\Gateways;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\DTO\PaymentInitiationResult;
use App\Payments\DTO\PaymentVerificationResult;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * IME Pay stub — checkout/admin plumbing is ready.
 * TODO: wire up real merchant credentials and API endpoints when approved.
 */
class ImePayGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'imepay';
    }

    public function initiate(Order $order): PaymentInitiationResult
    {
        // TODO: wire up real credentials — call IME Pay initiate API and return redirect/form.
        throw new RuntimeException(
            'IME Pay is not configured yet. Enable COD or eSewa, or set merchant credentials in config/payments.php.',
        );
    }

    public function verify(Request $request, ?Payment $payment = null): PaymentVerificationResult
    {
        // TODO: wire up real credentials — verify callback signature and payment status.
        return new PaymentVerificationResult(
            false,
            message: 'IME Pay verification is not configured yet.',
        );
    }
}
