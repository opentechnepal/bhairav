<?php

namespace App\Payments\Contracts;

use App\Payments\DTO\PaymentVerificationResult;
use Illuminate\Http\Request;

interface WebhookGateway extends PaymentGateway
{
    public function verifyWebhookSignature(Request $request): bool;

    public function handleWebhook(Request $request): PaymentVerificationResult;
}
