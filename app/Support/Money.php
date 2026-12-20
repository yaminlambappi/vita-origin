<?php

namespace App\Support;

use NumberFormatter;

class Money
{
    /**
     * Format an amount in minor units, dropping ".00" for whole amounts (e.g. "$49", "$49.50").
     */
    public static function format(?int $cents, string $currency = 'USD'): string
    {
        $cents ??= 0;
        $formatter = new NumberFormatter('en_US', NumberFormatter::CURRENCY);

        if ($cents % 100 === 0) {
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);
        }

        return $formatter->formatCurrency($cents / 100, strtoupper($currency));
    }

    /**
     * Convert a decimal string from a form (e.g. "49.90") to minor units.
     */
    public static function toCents(string|float|int|null $amount): ?int
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        return (int) round(((float) $amount) * 100);
    }

    public static function toDecimal(?int $cents): ?string
    {
        return $cents === null ? null : number_format($cents / 100, 2, '.', '');
    }
}
