<?php

namespace App\Enums;

enum StockBatchSource: string
{
    case Opening = 'opening';
    case Initial = 'initial';
    case Purchase = 'purchase';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Saldo awal',
            self::Initial => 'Stok awal',
            self::Purchase => 'Barang masuk',
            self::Adjustment => 'Penyesuaian',
        };
    }
}
