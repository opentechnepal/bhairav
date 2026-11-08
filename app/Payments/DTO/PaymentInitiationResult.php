<?php

namespace App\Payments\DTO;

class PaymentInitiationResult
{
    public function __construct(
        public readonly string $type,
        public readonly ?string $redirectUrl = null,
        public readonly array $formFields = [],
        public readonly ?string $paymentUrl = null,
    ) {}

    public static function redirect(string $url): self
    {
        return new self(type: 'redirect', redirectUrl: $url);
    }

    public static function form(string $url, array $fields): self
    {
        return new self(type: 'form', redirectUrl: $url, formFields: $fields);
    }

    public static function instructions(string $url): self
    {
        return new self(type: 'instructions', redirectUrl: $url);
    }
}
