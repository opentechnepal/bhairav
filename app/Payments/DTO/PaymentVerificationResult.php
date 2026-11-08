<?php

namespace App\Payments\DTO;

class PaymentVerificationResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $transactionRef = null,
        public readonly array $payload = [],
        public readonly ?string $message = null,
        /** True when the gateway response was authenticated (signed or API-verified). */
        public readonly bool $trusted = false,
    ) {}
}
