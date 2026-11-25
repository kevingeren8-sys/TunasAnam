<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_product_with_initial_stock(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/products', [
            'sku' => '00123',
            'name' => 'Indomie Goreng',
            'het' => '3.500',
            'initial_stock' => 40,
            'initial_cost' => '2.750',
        ])->assertRedirect();

        $product = Product::where('sku', '00123')->firstOrFail();
        $this->assertSame('00123', $product->sku);
        $this->assertSame(3500, $product->het);
        $this->assertSame(0, $product->general_discount_bp);
        $this->assertSame(3500, $product->generalPrice());
        $this->assertSame(40, $product->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::Initial->value,
            'quantity' => 40,
            'stock_after' => 40,
            'user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('stock_batches', [
            'product_id' => $product->id,
            'source' => 'initial',
            'unit_cost' => 2750,
            'quantity' => 40,
            'remaining' => 40,
        ]);
    }

    public function test_initial_stock_requires_cost(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/products', ['sku' => 'X1', 'name' => 'Kampas rem', 'het' => 30000, 'initial_stock' => 5])
            ->assertSessionHasErrors('initial_cost');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_without_initial_stock_has_no_movement(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post('/products', [
            'sku' => 'A1',
            'name' => 'Gula',
            'het' => '15000',
        ])->assertRedirect();

        $this->assertSame(0, Product::firstOrFail()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_sku_must_be_unique(): void
    {
        Product::factory()->create(['sku' => 'A1']);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/products', ['sku' => 'A1', 'name' => 'X', 'het' => 1000])
            ->assertSessionHasErrors('sku');
    }

    public function test_admin_sets_selling_discount_separately(): void
    {
        $product = Product::factory()->create(['het' => 80000]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put("/products/{$product->id}/selling-price", ['general_discount_bp' => '2500'])->assertRedirect();
        $this->assertSame(60000, $product->fresh()->generalPrice());

        $this->put("/products/{$product->id}/selling-price", ['general_discount_bp' => 'custom', 'general_discount_bp_custom' => '27,5'])->assertRedirect();
        $this->assertSame(2750, $product->fresh()->general_discount_bp);
        $this->assertSame(58000, $product->fresh()->generalPrice());

        $this->actingAs(User::factory()->cashier()->create())
            ->put("/products/{$product->id}/selling-price", ['general_discount_bp' => '0'])->assertForbidden();
    }

    public function test_product_page_shows_last_purchase(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['het' => 100000]);
        app(PurchaseService::class)->create([
            'supplier_id' => Supplier::factory()->create(['name' => 'PT Astra Test'])->id,
            'invoice_number' => 'F-9',
            'invoice_date' => now()->toDateString(),
            'tax_mode' => 'inclusive',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'het' => 100000, 'supplier_discount_bp' => 2000]],
        ], $admin);

        $this->actingAs($admin)->get("/products/{$product->id}")
            ->assertOk()
            ->assertSee('PT Astra Test')
            ->assertSee('Rp 100.000')
            ->assertSee('− 20%')
            ->assertSee('Rp 80.000')
            ->assertSee('Rp 72.072');
    }

    public function test_editing_product_does_not_touch_stock(): void
    {
        $product = Product::factory()->withStock(7)->create();

        $this->actingAs(User::factory()->admin()->create())->put("/products/{$product->id}", [
            'sku' => $product->sku,
            'name' => 'Nama baru',
            'het' => 9000,
            'stock' => 999,
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame('Nama baru', $product->name);
        $this->assertSame(7, $product->stock);
    }
}
