<?php

namespace Ssdev\Headless\Support;

/**
 * Amounts are decimal strings in the database and whole cents while counting, so nothing is lost to rounding.
 */
final class Money
{
    public static function toCents(string|int|float|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }

    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
