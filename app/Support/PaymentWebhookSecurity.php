<?php

namespace App\Support;

class PaymentWebhookSecurity
{
    public static function allowsUnsignedWebhooks(): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        return (bool) config('payments.allow_unsigned_webhooks');
    }
}
