<?php

namespace App\Enums;

enum TaxMode: string
{
    case Exclusive = 'exclusive';
    case Inclusive = 'inclusive';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Exclusive => 'Harga belum termasuk PPN',
            self::Inclusive => 'Harga sudah termasuk PPN',
            self::None => 'Tanpa PPN',
        };
    }
}
