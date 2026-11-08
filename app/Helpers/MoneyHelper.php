<?php

namespace App\Helpers;

class MoneyHelper
{
    public static function currency(): string
    {
        return (string) config('shop.currency', 'NPR');
    }

    public static function format(float|string|null $amount): string
    {
        return self::prefix().number_format((float) $amount, 2);
    }

    public static function prefix(): string
    {
        return (string) config('shop.currency_prefix', 'Rs. ');
    }
}
