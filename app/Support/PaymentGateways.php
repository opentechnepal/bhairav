<?php

namespace App\Support;

use App\Models\Shop;

class PaymentGateways
{
    public static function available(Shop $shop): array
    {
        return array_values(array_filter([
            $shop->esewa_enabled ? 'esewa' : null,
            $shop->imepay_enabled ? 'imepay' : null,
            $shop->khalti_enabled ? 'khalti' : null,
            $shop->cod_enabled ? 'cod' : null,
            $shop->manualPaymentConfigured() ? 'manual' : null,
        ]));
    }
}
