<?php

namespace Database\Factories;

use App\Enums\StockBatchSource;
use App\Models\Category;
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
            'category_id' => fn () => Category::where('name', 'Aftermarket')->value('id'),
        ];
    }

    /** Puts the product in the category with this name (created by the categories migration). */
    public function inCategory(string $name): static
    {
        return $this->state(fn () => ['category_id' => Category::where('name', $name)->value('id')]);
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
