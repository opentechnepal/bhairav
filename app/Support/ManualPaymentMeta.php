<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Shop;

class ManualPaymentMeta
{
    /** @return array<string, mixed> */
    public static function forShop(Shop $shop): array
    {
        $methods = $shop->manualPaymentMethodsForDisplay()
            ->map(fn ($method) => $method->toMetaArray())
            ->values()
            ->all();

        $first = $shop->manualPaymentMethodsForDisplay()->first();

        return [
            'type' => 'manual',
            'label' => $shop->manualPaymentLabel(),
            'instructions_url' => null,
            'instructions' => $shop->manual_payment_instructions,
            'methods' => $methods,
            'qr_url' => $first?->qrUrl() ?? $shop->manualPaymentQrUrl(),
            'bank' => $shop->manualPaymentBankDetails(),
        ];
    }

    /** @return array<string, mixed> */
    public static function forOrder(Order $order): array
    {
        $shop = $order->shop ?? $order->load('shop.manualPaymentMethods')->shop;

        return array_merge(self::forShop($shop), [
            'instructions_url' => route('orders.payment-instructions', $order),
        ]);
    }
}
