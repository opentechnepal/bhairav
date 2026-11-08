<?php

namespace App\Payments\Contracts;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\DTO\PaymentInitiationResult;
use App\Payments\DTO\PaymentVerificationResult;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    public function initiate(Order $order): PaymentInitiationResult;

    public function verify(Request $request, ?Payment $payment = null): PaymentVerificationResult;
}
