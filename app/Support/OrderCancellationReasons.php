<?php

namespace App\Support;

class OrderCancellationReasons
{
    /** @return array<string, string> */
    public static function presets(): array
    {
        return [
            'changed_mind' => 'Changed my mind',
            'ordered_by_mistake' => 'Ordered by mistake',
            'better_price' => 'Found a better price elsewhere',
            'delivery_too_slow' => 'Delivery is taking too long',
            'need_to_change' => 'Need to change items or address',
            'other' => 'Other',
        ];
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::presets());
    }

    /** @return list<array{code: string, label: string}> */
    public static function optionsForApi(): array
    {
        return collect(self::presets())
            ->map(fn (string $label, string $code) => ['code' => $code, 'label' => $label])
            ->values()
            ->all();
    }

    public static function buildNote(?string $code, ?string $customNote = null): string
    {
        $base = 'Cancelled by customer';
        $details = [];

        if ($code !== null && isset(self::presets()[$code])) {
            $details[] = self::presets()[$code];
        }

        $customNote = trim((string) $customNote);
        if ($customNote !== '') {
            $details[] = $customNote;
        }

        if ($details === []) {
            return $base;
        }

        return $base.': '.implode(' — ', $details);
    }
}
