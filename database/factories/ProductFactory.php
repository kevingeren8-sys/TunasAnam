<?php

namespace Database\Factories;

use App\Enums\StockBatchSource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->numerify('SKU-#####'),
            'name' => fake()->words(2, true),
            'het' => fake()->numberBetween(10, 200) * 500,
            'general_discount_bp' => 0,
        ];
    }

    /**
     * Stock is normally only changed through StockService; tests use this to set up state quickly.
     * Creates one FIFO batch so products.stock matches the batches.
     */
    public function withStock(int $stock, int $unitCost = 1000): static
    {
        return $this->afterCreating(function (Product $product) use ($stock, $unitCost) {
            $product->stockBatches()->create([
                'source' => StockBatchSource::Opening,
                'unit_cost' => $unitCost,
                'quantity' => $stock,
                'remaining' => $stock,
                'received_at' => now()->subDay(),
            ]);
            $product->forceFill(['stock' => $stock])->save();
        });
    }
}
