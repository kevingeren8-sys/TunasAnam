<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Supplier $supplier;

    private Product $kampas;

    private Product $oli;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->supplier = Supplier::factory()->create();
        $this->kampas = Product::factory()->create(['name' => 'Kampas Rem']);
        $this->oli = Product::factory()->create(['name' => 'Oli Mesin']);
    }

    /** @param array<string, mixed> $overrides */
    private function postPurchase(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->admin)->post('/purchases', [
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now()->toDateString(),
            'tax_invoice_number' => '010.000-26.00000001',
            'tax_mode' => 'exclusive',
            'items' => [
                ['product_id' => $this->kampas->id, 'quantity' => 10, 'unit_price' => '12.000'],
                ['product_id' => $this->oli->id, 'quantity' => 3, 'unit_price' => '45.500'],
                ['product_id' => '', 'quantity' => '', 'unit_price' => ''],
            ],
            ...$overrides,
        ]);
    }

    public function test_exclusive_invoice_adds_ppn_on_top_and_stocks_goods(): void
    {
        $this->postPurchase()->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->assertSame(256500, $purchase->subtotal);
        $this->assertSame(28215, $purchase->tax_amount);
        $this->assertSame(284715, $purchase->total);
        $this->assertCount(2, $purchase->items);

        $this->assertSame(10, $this->kampas->fresh()->stock);
        $this->assertSame(3, $this->oli->fresh()->stock);
        $this->assertDatabaseHas('stock_batches', ['product_id' => $this->kampas->id, 'source' => 'purchase', 'unit_cost' => 12000, 'remaining' => 10]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->kampas->id,
            'purchase_id' => $purchase->id,
            'type' => StockMovementType::Purchase->value,
            'quantity' => 10,
            'stock_after' => 10,
        ]);
    }

    public function test_inclusive_invoice_splits_dpp_and_ppn_and_cost_excludes_ppn(): void
    {
        $this->postPurchase([
            'tax_mode' => 'inclusive',
            'items' => [
                ['product_id' => $this->kampas->id, 'quantity' => 10, 'unit_price' => '11.100'],
                ['product_id' => $this->oli->id, 'quantity' => 3, 'unit_price' => '10.000'],
            ],
        ])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->assertSame(127027, $purchase->subtotal);
        $this->assertSame(13973, $purchase->tax_amount);
        $this->assertSame(141000, $purchase->total);
        $this->assertDatabaseHas('stock_batches', ['product_id' => $this->kampas->id, 'unit_cost' => 10000]);
        $this->assertDatabaseHas('stock_batches', ['product_id' => $this->oli->id, 'unit_cost' => 9009]);
    }

    public function test_invoice_without_ppn(): void
    {
        $this->postPurchase(['tax_mode' => 'none'])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->assertSame(0, $purchase->tax_amount);
        $this->assertSame(256500, $purchase->total);
    }

    public function test_ppn_can_be_corrected_to_match_invoice(): void
    {
        $this->postPurchase(['tax_amount' => '28.216'])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->assertSame(28216, $purchase->tax_amount);
        $this->assertSame(284716, $purchase->total);
        $this->assertDatabaseHas('stock_batches', ['product_id' => $this->kampas->id, 'unit_cost' => 12000]);
    }

    public function test_same_invoice_number_for_same_supplier_is_rejected(): void
    {
        $this->postPurchase()->assertRedirect();
        $this->postPurchase()->assertSessionHasErrors('invoice_number');

        $this->assertDatabaseCount('purchases', 1);
        $this->assertSame(10, $this->kampas->fresh()->stock);
    }

    public function test_invalid_row_saves_nothing(): void
    {
        $this->postPurchase([
            'items' => [
                ['product_id' => $this->kampas->id, 'quantity' => 10, 'unit_price' => '12000'],
                ['product_id' => $this->oli->id, 'quantity' => 0, 'unit_price' => '1000'],
            ],
        ])->assertSessionHasErrors('items.1.quantity');

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('stock_batches', 0);
        $this->assertSame(0, $this->kampas->fresh()->stock);
    }

    public function test_line_price_from_het_and_supplier_discount(): void
    {
        $this->kampas->update(['het' => 100000]);

        $this->postPurchase([
            'tax_mode' => 'inclusive',
            'items' => [
                // unit_price sent by the browser is ignored; the server recomputes it from HET and discount
                ['product_id' => $this->kampas->id, 'quantity' => 10, 'het' => '100.000', 'supplier_discount' => '20', 'unit_price' => '1'],
                ['product_id' => $this->oli->id, 'quantity' => 4, 'het' => '350.000', 'supplier_discount' => '32,5', 'unit_price' => ''],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('purchase_items', [
            'product_id' => $this->kampas->id, 'het' => 100000, 'supplier_discount_bp' => 2000, 'unit_price' => 80000,
        ]);
        $this->assertDatabaseHas('purchase_items', [
            'product_id' => $this->oli->id, 'het' => 350000, 'supplier_discount_bp' => 3250, 'unit_price' => 236250,
        ]);
        // 80.000 incl. PPN -> DPP 72.072 per unit
        $this->assertDatabaseHas('stock_batches', ['product_id' => $this->kampas->id, 'unit_cost' => 72072]);
    }

    public function test_new_het_on_invoice_updates_product_for_all_stock(): void
    {
        $this->kampas->update(['het' => 76000]);

        $this->postPurchase([
            'tax_mode' => 'inclusive',
            'items' => [['product_id' => $this->kampas->id, 'quantity' => 5, 'het' => '80000', 'supplier_discount' => '20']],
        ])->assertSessionHas('success', fn (string $message) => str_contains($message, 'HET Kampas Rem diperbarui dari Rp 76.000 ke Rp 80.000'));

        $this->assertSame(80000, $this->kampas->fresh()->het);
    }

    public function test_same_het_does_not_report_change(): void
    {
        $this->kampas->update(['het' => 80000]);

        $this->postPurchase([
            'tax_mode' => 'inclusive',
            'items' => [['product_id' => $this->kampas->id, 'quantity' => 5, 'het' => '80000', 'supplier_discount' => '20']],
        ])->assertSessionHas('success', fn (string $message) => ! str_contains($message, 'HET'));
    }

    public function test_discount_needs_het_and_line_needs_price_or_discount(): void
    {
        $this->postPurchase([
            'items' => [
                ['product_id' => $this->kampas->id, 'quantity' => 1, 'het' => '', 'supplier_discount' => '20'],
                ['product_id' => $this->oli->id, 'quantity' => 1, 'het' => '', 'supplier_discount' => '', 'unit_price' => ''],
                ['product_id' => $this->oli->id, 'quantity' => 1, 'het' => '1000', 'supplier_discount' => '12,345'],
            ],
        ])->assertSessionHasErrors(['items.0.het', 'items.1.unit_price', 'items.2.supplier_discount']);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_purchase_pages_render(): void
    {
        $this->postPurchase();
        $purchase = Purchase::firstOrFail();

        $this->actingAs($this->admin)->get('/purchases')->assertOk()->assertSee('INV-001');
        $this->get("/purchases/{$purchase->id}")->assertOk()->assertSee('Kampas Rem');
        $this->get('/purchases/create')->assertOk();
        $this->get("/products/{$this->kampas->id}")->assertOk()->assertSee('INV-001');
    }
}
