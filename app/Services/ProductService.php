<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  array{sku: string, name: string, het: int, initial_stock?: int|null, initial_cost?: int|null}  $data
     */
    public function create(array $data, User $user): Product
    {
        return DB::transaction(function () use ($data, $user) {
            $product = Product::create([
                'sku' => $data['sku'],
                'name' => $data['name'],
                'het' => $data['het'],
            ]);

            $initialStock = (int) ($data['initial_stock'] ?? 0);

            if ($initialStock > 0) {
                $this->stock->recordInitial($product, $initialStock, (int) ($data['initial_cost'] ?? 0), $user);
            }

            return $product;
        });
    }
}
