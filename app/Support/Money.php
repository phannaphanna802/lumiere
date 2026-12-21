<?php

namespace App\Support;

/**
 * Tiny money helper. All arithmetic is done on integer cents so we never
 * accumulate floating point errors (0.1 + 0.2 != 0.3).
 */
final class Money
{
    /** "12.50" | 12.5 | null  =>  1250 */
    public static function toCents(string|int|float|null $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        return (int) round(((float) $amount) * 100);
    }

    /** 1250 => "12.50" (DECIMAL(10,2) compatible string) */
    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** Percentage of an amount in cents, rounded half up. */
    public static function percentOf(int $cents, string|int|float $percent): int
    {
        return (int) round($cents * ((float) $percent) / 100);
    }

    public static function format(string|int|float|null $amount, ?string $symbol = null): string
    {
        $symbol ??= setting('currency_symbol', '$');

        return $symbol.number_format((float) $amount, 2);
    }
}
