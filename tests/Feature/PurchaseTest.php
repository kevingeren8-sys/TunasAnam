<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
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

    private function aftermarket(): int
    {
        return Category::where('name', 'Aftermarket')->value('id');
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

    public function test_row_error_is_shown_next_to_the_wrong_field(): void
    {
        $this->from('/purchases/create')->postPurchase([
            'items' => [
                ['product_id' => $this->kampas->id, 'quantity' => 2, 'unit_price' => '10000'],
                ['product_id' => $this->oli->id, 'quantity' => 0, 'unit_price' => '5000'],
            ],
        ])->assertRedirect('/purchases/create');

        $html = $this->get('/purchases/create')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/name="items\[1\]\[quantity\]" value="0"\s+class="form-control\s+is-invalid\s*"/', $html);
        $this->assertDoesNotMatchRegularExpression('/name="items\[0\]\[quantity\]"[^>]*is-invalid/', $html);
        $this->assertStringContainsString('<div class="invalid-feedback">Qty baris 2 minimal 1.</div>', $html);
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

    public function test_new_product_row_creates_the_product_with_het_and_stock(): void
    {
        $this->postPurchase([
            'tax_mode' => 'inclusive',
            'items' => [
                ['new' => '1', 'new_category_id' => $this->aftermarket(), 'new_sku' => ' 00777 ', 'new_name' => 'Evalube 4T Runner 0.8', 'quantity' => 24, 'het' => '76.000', 'supplier_discount' => '32,5'],
                ['product_id' => $this->kampas->id, 'quantity' => 2, 'unit_price' => '12.000'],
            ],
        ])->assertSessionHasNoErrors()->assertSessionHas('success', fn ($message) => str_contains($message, 'Produk baru: Evalube 4T Runner 0.8'));

        $product = Product::where('sku', '00777')->sole();
        $this->assertSame('Evalube 4T Runner 0.8', $product->name);
        $this->assertSame(76000, $product->het);
        $this->assertSame(24, $product->stock);
        $this->assertSame(0, $product->general_discount_bp);

        $item = $product->purchaseItems()->sole();
        $this->assertSame(51300, $item->unit_price); // 76.000 - 32,5%
        $this->assertSame(46216, $item->unit_cost); // DPP per unit (PPN split out)
    }

    public function test_new_product_row_needs_sku_name_and_het_and_a_free_sku(): void
    {
        $this->kampas->update(['sku' => 'KMP-1']);

        $this->postPurchase(['items' => [
            ['new' => '1', 'new_category_id' => $this->aftermarket(), 'new_sku' => '', 'new_name' => 'Tanpa SKU', 'quantity' => 1, 'unit_price' => '1.000'],
            ['new' => '1', 'new_category_id' => $this->aftermarket(), 'new_sku' => 'kmp-1', 'new_name' => 'Kampas lagi', 'quantity' => 1, 'het' => 2000, 'unit_price' => '1.000'],
            ['new' => '1', 'new_category_id' => $this->aftermarket(), 'new_sku' => 'N-1', 'new_name' => 'Baru', 'quantity' => 1, 'het' => 2000, 'unit_price' => '1.000'],
            ['new' => '1', 'new_category_id' => $this->aftermarket(), 'new_sku' => 'n-1', 'new_name' => 'Baru dobel', 'quantity' => 1, 'het' => 2000, 'unit_price' => '1.000'],
            ['new' => '1', 'new_category_id' => $this->aftermarket(), 'new_sku' => 'N-5', 'new_name' => '', 'quantity' => 1, 'het' => 2000, 'unit_price' => '1.000'],
        ]])->assertSessionHasErrors([
            'items.0.new_sku', 'items.0.het', 'items.1.new_sku', 'items.2.new_sku', 'items.3.new_sku', 'items.4.new_name',
        ]);

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('products', 2);
    }

    public function test_product_without_het_needs_het_on_its_first_invoice(): void
    {
        $this->kampas->update(['het' => null]);

        $this->postPurchase()->assertSessionHasErrors(['items.0.het']);
        $this->assertDatabaseCount('purchases', 0);

        $this->postPurchase(['items' => [['product_id' => $this->kampas->id, 'quantity' => 4, 'het' => '20.000', 'unit_price' => '12.000']]])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn ($message) => ! str_contains($message, 'diperbarui'));

        $this->assertSame(20000, $this->kampas->refresh()->het);
        $this->assertSame(4, $this->kampas->stock);
    }

    public function test_failed_invoice_creates_no_new_product(): void
    {
        $this->kampas->update(['het' => null]);

        $this->expectException(ValidationException::class);

        try {
            app(PurchaseService::class)->create([
                'supplier_id' => $this->supplier->id,
                'invoice_number' => 'X-1',
                'invoice_date' => now()->toDateString(),
                'tax_mode' => 'none',
                'items' => [
                    ['product_id' => null, 'new_product' => ['sku' => 'NEW-9', 'name' => 'Baru', 'category_id' => $this->aftermarket()], 'quantity' => 1, 'het' => 5000, 'unit_price' => 3000],
                    ['product_id' => $this->kampas->id, 'quantity' => 1, 'unit_price' => 3000],
                ],
            ], $this->admin);
        } finally {
            $this->assertDatabaseMissing('products', ['sku' => 'NEW-9']);
            $this->assertDatabaseCount('purchases', 0);
        }
    }

    public function test_purchase_pages_render(): void
    {
        $this->postPurchase();
        $purchase = Purchase::firstOrFail();

        $this->actingAs($this->admin)->get('/purchases')->assertOk()->assertSee('INV-001');
        $this->get("/purchases/{$purchase->id}")->assertOk()->assertSee('Kampas Rem');
        // Most supplier prices already include PPN, so that is the default (the admin can still change it).
        $this->get('/purchases/create')->assertOk()->assertSee('<option value="inclusive" selected>', false);
        $this->get("/products/{$this->kampas->id}")->assertOk()->assertSee('INV-001');
    }
}
