<?php

namespace App\Support;

/**
 * Whole Rupiah amounts in Indonesian words, for invoices: 5394000 -> "Lima juta tiga ratus sembilan puluh empat ribu rupiah".
 */
class Terbilang
{
    private const WORDS = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    public static function rupiah(int $amount): string
    {
        $words = $amount === 0 ? 'nol' : self::words(abs($amount));

        return ucfirst(($amount < 0 ? 'minus ' : '').$words.' rupiah');
    }

    private static function words(int $n): string
    {
        $text = match (true) {
            $n < 12 => self::WORDS[$n],
            $n < 20 => self::WORDS[$n - 10].' belas',
            $n < 100 => self::words(intdiv($n, 10)).' puluh '.self::words($n % 10),
            $n < 200 => 'seratus '.self::words($n - 100),
            $n < 1_000 => self::words(intdiv($n, 100)).' ratus '.self::words($n % 100),
            $n < 2_000 => 'seribu '.self::words($n - 1_000),
            $n < 1_000_000 => self::words(intdiv($n, 1_000)).' ribu '.self::words($n % 1_000),
            $n < 1_000_000_000 => self::words(intdiv($n, 1_000_000)).' juta '.self::words($n % 1_000_000),
            $n < 1_000_000_000_000 => self::words(intdiv($n, 1_000_000_000)).' miliar '.self::words($n % 1_000_000_000),
            default => self::words(intdiv($n, 1_000_000_000_000)).' triliun '.self::words($n % 1_000_000_000_000),
        };

        return trim(preg_replace('/\s+/', ' ', $text));
    }
}
