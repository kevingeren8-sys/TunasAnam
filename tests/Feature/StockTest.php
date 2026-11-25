<?php

namespace Tests\Feature;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    public function test_adjustment_requires_reason(): void
    {
        $product = Product::factory()->withStock(5)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/products/{$product->id}/adjust", ['quantity' => -2])
            ->assertSessionHasErrors('reason');

        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_negative_adjustment_takes_from_oldest_batch(): void
    {
        $product = Product::factory()->withStock(5, unitCost: 1000)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/products/{$product->id}/adjust", ['quantity' => -2, 'reason' => 'damaged'])
            ->assertRedirect();

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(3, (int) $product->stockBatches()->sum('remaining'));
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::Adjustment->value,
            'quantity' => -2,
            'stock_after' => 3,
            'reason' => AdjustmentReason::Damaged->value,
        ]);
    }

    public function test_positive_adjustment_adds_batch_at_latest_cost(): void
    {
        $product = Product::factory()->withStock(2, unitCost: 4500)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/products/{$product->id}/adjust", ['quantity' => 3, 'reason' => 'count_mismatch'])
            ->assertRedirect();

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_batches', [
            'product_id' => $product->id,
            'source' => 'adjustment',
            'unit_cost' => 4500,
            'remaining' => 3,
        ]);
    }

    public function test_adjustment_cannot_make_stock_negative(): void
    {
        $product = Product::factory()->withStock(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/products/{$product->id}/adjust", ['quantity' => -3, 'reason' => 'lost'])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
