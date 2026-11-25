<?php

namespace App\Enums;

enum AdjustmentReason: string
{
    case Damaged = 'damaged';
    case Lost = 'lost';
    case CountMismatch = 'count_mismatch';

    public function label(): string
    {
        return match ($this) {
            self::Damaged => 'Rusak',
            self::Lost => 'Hilang',
            self::CountMismatch => 'Selisih hitung',
        };
    }
}
