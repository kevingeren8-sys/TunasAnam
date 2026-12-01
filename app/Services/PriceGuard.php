<?php

namespace App\Services;

use App\Models\Product;

/**
 * Flags a selling price that needs an admin's approval: when the price without VAT (DPP) is lower
 * than the FIFO cost of the units being sold. Messages for cashiers never mention the cost.
 */
class PriceGuard
{
    public function __construct(private StockService $stock) {}

    public function needsApproval(Product $product, int $unitPrice, int $quantity): bool
    {
        $cost = $this->stock->peekCost($product, $quantity);

        if ($cost === null) {
            return false; // Not enough stock; checkout rejects it for that reason instead.
        }

        return self::isBelowCost($unitPrice * $quantity, $cost);
    }

    /** True when the price without VAT (DPP) of a line total is lower than its FIFO cost. */
    public static function isBelowCost(int $lineTotal, int $cost): bool
    {
        $rate = (int) config('pos.ppn_rate');
        $dpp = intdiv(2 * $lineTotal * 100 + (100 + $rate), 2 * (100 + $rate));

        return $dpp < $cost;
    }

    public static function message(Product $product): string
    {
        return "Harga {$product->name} perlu persetujuan admin.";
    }
}
