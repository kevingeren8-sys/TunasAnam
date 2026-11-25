<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FifoCostTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->product = Product::factory()->create(['het' => 20000]);

        $this->receive('A-1', 5, 10000);
        $this->receive('B-1', 5, 12000);
    }

    private function receive(string $invoice, int $quantity, int $unitPrice): void
    {
        app(PurchaseService::class)->create([
            'supplier_id' => Supplier::factory()->create()->id,
            'invoice_number' => $invoice,
            'invoice_date' => now()->toDateString(),
            'tax_mode' => 'exclusive',
            'items' => [['product_id' => $this->product->id, 'quantity' => $quantity, 'unit_price' => $unitPrice]],
        ], $this->admin);
    }

    private function sell(int $quantity): Sale
    {
        return app(SaleService::class)->checkout($this->admin, ['items' => [$this->product->id => ['quantity' => $quantity]]], 20000 * $quantity);
    }

    public function test_sale_cost_uses_oldest_batches_first(): void
    {
        $sale = $this->sell(7);

        $item = $sale->items()->firstOrFail();
        $this->assertSame(5 * 10000 + 2 * 12000, $item->cost_total);
        $this->assertCount(2, $item->batches);

        $remaining = $this->product->stockBatches()->orderBy('id')->pluck('remaining')->all();
        $this->assertSame([0, 3], $remaining);
        $this->assertSame(3, $this->product->fresh()->stock);
    }

    public function test_next_sale_continues_from_newer_batch(): void
    {
        $this->sell(5);
        $second = $this->sell(2);

        $this->assertSame(2 * 12000, $second->items()->firstOrFail()->cost_total);
    }

    public function test_void_returns_units_to_their_original_batches(): void
    {
        $sale = $this->sell(7);

        app(SaleService::class)->void($sale, $this->admin);

        $remaining = $this->product->stockBatches()->orderBy('id')->pluck('remaining')->all();
        $this->assertSame([5, 5], $remaining);
        $this->assertSame(10, $this->product->fresh()->stock);

        // After the void, the oldest (cheapest) units are sold first again.
        $this->assertSame(5 * 10000, $this->sell(5)->items()->firstOrFail()->cost_total);
    }

    public function test_product_stock_always_equals_batch_remaining(): void
    {
        $this->sell(3);
        $this->sell(4);

        $this->assertSame($this->product->fresh()->stock, (int) $this->product->stockBatches()->sum('remaining'));
    }
}
