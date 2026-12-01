<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Initial = 'initial';
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Void = 'void';
    case Adjustment = 'adjustment';
    case PurchaseCancel = 'purchase_cancel';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Stok awal',
            self::Purchase => 'Barang masuk',
            self::Sale => 'Penjualan',
            self::Void => 'Void penjualan',
            self::Adjustment => 'Penyesuaian',
            self::PurchaseCancel => 'Batal barang masuk',
        };
    }
}
