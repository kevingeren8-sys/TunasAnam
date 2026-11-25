<?php

namespace App\Support;

class Rupiah
{
    public static function format(int $amount): string
    {
        return ($amount < 0 ? '-' : '').'Rp '.number_format(abs($amount), 0, ',', '.');
    }

    /** Short form for chart axes: Rp 850 rb, Rp 1,2 jt, Rp 3,4 M. */
    public static function short(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $abs = abs($amount);

        return $sign.match (true) {
            $abs >= 1_000_000_000 => 'Rp '.self::decimal($abs / 1_000_000_000).' M',
            $abs >= 1_000_000 => 'Rp '.self::decimal($abs / 1_000_000).' jt',
            $abs >= 1_000 => 'Rp '.self::decimal($abs / 1_000).' rb',
            default => 'Rp '.$abs,
        };
    }

    private static function decimal(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}
