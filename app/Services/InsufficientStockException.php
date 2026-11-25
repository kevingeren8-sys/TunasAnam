<?php

namespace App\Services;

use App\Models\Product;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public static function for(Product $product, int $requested): self
    {
        return new self("Stok {$product->name} tidak cukup (tersisa {$product->stock}, diminta {$requested}).");
    }
}
