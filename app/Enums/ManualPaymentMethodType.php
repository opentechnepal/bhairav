<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ManualPaymentMethodType: string implements HasLabel
{
    case Bank = 'bank';
    case Esewa = 'esewa';
    case Khalti = 'khalti';
    case Fonepay = 'fonepay';
    case ConnectIps = 'connect_ips';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Bank => 'Bank transfer',
            self::Esewa => 'eSewa',
            self::Khalti => 'Khalti',
            self::Fonepay => 'Fonepay',
            self::ConnectIps => 'Connect IPS',
            self::Other => 'Other QR / wallet',
        };
    }

    public function walletIdLabel(): ?string
    {
        return match ($this) {
            self::Esewa => 'eSewa ID / mobile number',
            self::Khalti => 'Khalti ID / mobile number',
            self::Fonepay => 'Fonepay number',
            self::ConnectIps => 'Connect IPS ID',
            default => null,
        };
    }

    public function showsBankFields(): bool
    {
        return $this === self::Bank;
    }

    public function showsWalletId(): bool
    {
        return $this !== self::Bank;
    }
}
