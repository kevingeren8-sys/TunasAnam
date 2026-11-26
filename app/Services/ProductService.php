<?php

namespace App\Services;

use App\Models\Product;

/**
 * New products start with SKU and name only: no HET, no stock, no cost. Stock, cost (per supplier
 * invoice) and the HET come in through Barang Masuk.
 */
class ProductService
{
    /**
     * @param  array{sku: string, name: string}  $data
     */
    public function create(array $data): Product
    {
        return Product::create([
            'sku' => trim($data['sku']),
            'name' => trim($data['name']),
        ]);
    }
}
