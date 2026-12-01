<?php

namespace Tests\Feature;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\SalesReportService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseCancelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Supplier $supplier;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->supplier = Supplier::factory()->create();
        $this->product = Product::factory()->create(['het' => 20000]);
    }

    private function purchase(string $number = 'F-1', int $quantity = 10, int $unitPrice = 10000): Purchase
    {
        return app(PurchaseService::class)->create([
            'supplier_id' => $this->supplier->id,
            'invoice_number' => $number,
            'invoice_date' => now()->toDateString(),
            'tax_mode' => 'exclusive',
            'items' => [['product_id' => $this->product->id, 'quantity' => $quantity, 'unit_price' => $unitPrice]],
        ], $this->admin);
    }

    public function test_admin_cancels_untouched_invoice_and_stock_is_taken_back(): void
    {
        $purchase = $this->purchase();

        $this->actingAs($this->admin)
            ->post("/purchases/{$purchase->id}/cancel", ['cancel_reason' => 'Salah input qty'])
            ->assertRedirect("/purchases/{$purchase->id}");

        $purchase->refresh();
        $this->assertTrue($purchase->isCancelled());
        $this->assertSame('Salah input qty', $purchase->cancel_reason);
        $this->assertSame($this->admin->id, $purchase->cancelled_by);
        $this->assertSame(0, $this->product->fresh()->stock);
        $this->assertSame(0, (int) $this->product->stockBatches()->sum('remaining'));
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'purchase_id' => $purchase->id,
            'type' => StockMovementType::PurchaseCancel->value,
            'quantity' => -10,
            'stock_after' => 0,
        ]);
    }

    public function test_reason_is_required(): void
    {
        $purchase = $this->purchase();

        $this->actingAs($this->admin)
            ->post("/purchases/{$purchase->id}/cancel", ['cancel_reason' => ''])
            ->assertSessionHasErrors('cancel_reason');

        $this->assertFalse($purchase->fresh()->isCancelled());
    }

    public function test_invoice_with_sold_units_cannot_be_cancelled(): void
    {
        $purchase = $this->purchase();
        app(SaleService::class)->checkout($this->admin, ['items' => [$this->product->id => ['quantity' => 1]]], 20000);

        $this->actingAs($this->admin)
            ->post("/purchases/{$purchase->id}/cancel", ['cancel_reason' => 'Salah'])
            ->assertSessionHasErrors('purchase');

        $this->assertFalse($purchase->fresh()->isCancelled());
        $this->assertSame(9, $this->product->fresh()->stock);
    }

    public function test_invoice_with_adjusted_units_cannot_be_cancelled(): void
    {
        $purchase = $this->purchase();
        app(StockService::class)->adjust($this->product, -1, AdjustmentReason::cases()[0], $this->admin);

        $this->actingAs($this->admin)
            ->post("/purchases/{$purchase->id}/cancel", ['cancel_reason' => 'Salah'])
            ->assertSessionHasErrors('purchase');

        $this->assertFalse($purchase->fresh()->isCancelled());
    }

    public function test_cancelling_twice_is_rejected(): void
    {
        $purchase = $this->purchase();
        app(PurchaseService::class)->cancel($purchase, $this->admin, 'Salah');

        $this->actingAs($this->admin)
            ->post("/purchases/{$purchase->id}/cancel", ['cancel_reason' => 'Lagi'])
            ->assertSessionHasErrors('purchase');

        $this->assertSame(1, $this->product->stockMovements()->where('type', StockMovementType::PurchaseCancel)->count());
    }

    public function test_same_invoice_number_can_be_entered_again_after_cancel(): void
    {
        $purchase = $this->purchase('F-9');
        app(PurchaseService::class)->cancel($purchase, $this->admin, 'Salah harga');

        $this->actingAs($this->admin)->post('/purchases', [
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'F-9',
            'invoice_date' => now()->toDateString(),
            'tax_mode' => 'exclusive',
            'items' => [['product_id' => $this->product->id, 'quantity' => 4, 'unit_price' => '9.000']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Purchase::where('invoice_number', 'F-9')->count());
        $this->assertSame(4, $this->product->fresh()->stock);
    }

    public function test_cancelled_invoice_leaves_input_vat_and_adjustment_cost(): void
    {
        $this->purchase('F-1', 5, 10000);
        $wrong = $this->purchase('F-2', 5, 99000);
        app(PurchaseService::class)->cancel($wrong, $this->admin, 'Harga salah');

        $this->assertSame(5500, app(SalesReportService::class)->vat(now())->input);

        $this->actingAs($this->admin)->get('/reports/input-vat?month='.now()->month)
            ->assertOk()
            ->assertSee('F-1')
            ->assertDontSee('F-2');

        app(StockService::class)->adjust($this->product, 1, AdjustmentReason::cases()[0], $this->admin);
        $this->assertSame(10000, $this->product->stockBatches()->latest('id')->value('unit_cost'));
    }

    public function test_purchase_pages_show_cancelled_state(): void
    {
        $purchase = $this->purchase();
        $this->actingAs($this->admin)->get("/purchases/{$purchase->id}")->assertOk()->assertSee('Batalkan faktur');

        app(PurchaseService::class)->cancel($purchase, $this->admin, 'Salah supplier');

        $this->actingAs($this->admin)->get("/purchases/{$purchase->id}")->assertOk()->assertSee('Salah supplier')->assertDontSee('Batalkan faktur');
        $this->actingAs($this->admin)->get('/purchases')->assertOk()->assertSee('Dibatalkan');
    }
}
