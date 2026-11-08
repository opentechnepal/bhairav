<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MarketingContactSource: string implements HasLabel
{
    case Order = 'order';
    case Import = 'import';
    case Manual = 'manual';
    case Newsletter = 'newsletter';

    public function getLabel(): string
    {
        return match ($this) {
            self::Order => 'Order',
            self::Import => 'Import',
            self::Manual => 'Manual',
            self::Newsletter => 'Newsletter',
        };
    }
}
