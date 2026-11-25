<?php

namespace Tests\Feature;

use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function makeSale(User $cashier, Product $product, int $qty = 1): Sale
    {
        return app(SaleService::class)->checkout($cashier, ['items' => [$product->id => ['quantity' => $qty]]], $product->het * $qty);
    }

    public function test_cashier_sees_only_own_sales(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $me = User::factory()->cashier()->create();
        $other = User::factory()->cashier()->create();
        $mine = $this->makeSale($me, $product);
        $theirs = $this->makeSale($other, $product);

        $this->actingAs($me)->get('/sales')
            ->assertOk()
            ->assertSee($mine->invoice_number)
            ->assertDontSee($theirs->invoice_number);
    }

    public function test_admin_sees_all_sales(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $a = $this->makeSale(User::factory()->cashier()->create(), $product);
        $b = $this->makeSale(User::factory()->cashier()->create(), $product);

        $this->actingAs(User::factory()->admin()->create())->get('/sales')
            ->assertSee($a->invoice_number)
            ->assertSee($b->invoice_number);
    }

    public function test_receipt_visible_to_owner_and_admin_but_not_other_cashier(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $owner = User::factory()->cashier()->create();
        $sale = $this->makeSale($owner, $product);

        $this->actingAs($owner)->get("/sales/{$sale->id}")->assertOk()->assertSee($product->name);
        $this->actingAs(User::factory()->admin()->create())->get("/sales/{$sale->id}")->assertOk();
        $this->actingAs(User::factory()->cashier()->create())->get("/sales/{$sale->id}")->assertForbidden();
    }

    public function test_admin_voids_sale_and_stock_is_returned(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $sale = $this->makeSale(User::factory()->cashier()->create(), $product, 4);
        $admin = User::factory()->admin()->create();
        $this->assertSame(6, $product->fresh()->stock);

        $this->actingAs($admin)
            ->post("/sales/{$sale->id}/void", ['void_reason' => 'salah input'])
            ->assertRedirect(route('sales.show', $sale));

        $sale->refresh();
        $this->assertSame(SaleStatus::Voided, $sale->status);
        $this->assertSame($admin->id, $sale->voided_by);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'sale_id' => $sale->id,
            'type' => StockMovementType::Void->value,
            'quantity' => 4,
            'stock_after' => 10,
        ]);
        $this->assertDatabaseCount('sales', 1); // never deleted
    }

    public function test_sale_cannot_be_voided_twice(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $sale = $this->makeSale(User::factory()->cashier()->create(), $product, 2);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post("/sales/{$sale->id}/void");
        $this->post("/sales/{$sale->id}/void")->assertSessionHasErrors('sale');

        $this->assertSame(10, $product->fresh()->stock);
    }
}
