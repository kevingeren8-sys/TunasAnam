<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Percentages with up to two decimals, stored as integer basis points (32,5% = 3250),
 * so price maths never needs floats.
 */
class Percent
{
    public const PATTERN = '/^\d{1,3}([.,]\d{1,2})?$/';

    /** Parses "32,5", "32.5" or "20" into basis points. */
    public static function toBasisPoints(string $value): int
    {
        $value = trim($value);

        if (! preg_match(self::PATTERN, $value)) {
            throw new InvalidArgumentException("Persentase tidak valid: {$value}");
        }

        [$whole, $fraction] = array_pad(preg_split('/[.,]/', $value), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    /** 3250 -> "32,5%". */
    public static function format(int $basisPoints): string
    {
        return self::number($basisPoints).'%';
    }

    /** 3250 -> "32,5" (for form inputs). */
    public static function number(int $basisPoints): string
    {
        $whole = intdiv($basisPoints, 100);
        $fraction = rtrim(str_pad((string) ($basisPoints % 100), 2, '0', STR_PAD_LEFT), '0');

        return $whole.($fraction !== '' ? ','.$fraction : '');
    }

    /** Amount x (100% - discount), rounded half up to whole Rupiah. */
    public static function discount(int $amount, int $basisPoints): int
    {
        return intdiv(2 * $amount * (10000 - $basisPoints) + 10000, 20000);
    }
}
