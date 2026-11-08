<?php

namespace App\Payments;

use App\Payments\Contracts\PaymentGateway;
use App\Payments\Gateways\CashOnDeliveryGateway;
use App\Payments\Gateways\EsewaGateway;
use App\Payments\Gateways\ImePayGateway;
use App\Payments\Gateways\KhaltiGateway;
use App\Payments\Gateways\ManualPaymentGateway;
use InvalidArgumentException;

class PaymentManager
{
    public function gateway(string $name): PaymentGateway
    {
        return match ($name) {
            'cod' => app(CashOnDeliveryGateway::class),
            'esewa' => app(EsewaGateway::class),
            'imepay' => app(ImePayGateway::class),
            'khalti' => app(KhaltiGateway::class),
            'manual' => app(ManualPaymentGateway::class),
            default => throw new InvalidArgumentException("Unknown gateway: {$name}"),
        };
    }
}
