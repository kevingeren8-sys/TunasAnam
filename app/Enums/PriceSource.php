<?php

namespace App\Enums;

enum PriceSource: string
{
    case General = 'general';
    case CustomerDiscount = 'customer_discount';
    case CustomerPrice = 'customer_price';
    case ChosenDiscount = 'chosen_discount';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Harga umum',
            self::CustomerDiscount => 'Diskon customer',
            self::CustomerPrice => 'Harga terakhir customer',
            self::ChosenDiscount => 'Diskon dipilih',
            self::Manual => 'Harga manual',
        };
    }
}
