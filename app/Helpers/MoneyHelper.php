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

    /**
     * Whole-currency format for short savings labels ("Save Rs. 240").
     */
    public static function formatCompact(float|string|null $amount): string
    {
        return self::prefix().number_format((float) $amount, 0);
    }

    public static function prefix(): string
    {
        return (string) config('shop.currency_prefix', 'Rs. ');
    }
}
