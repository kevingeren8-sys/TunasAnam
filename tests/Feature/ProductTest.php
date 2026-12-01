<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_product_with_sku_and_name_only(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/products', [
            'sku' => '00123',
            'name' => 'Evalube 4T Runner 0.8',
            'category_id' => Category::where('name', 'Oli')->value('id'),
            'het' => '76.000',
            'initial_stock' => 600,
            'initial_cost' => '40.000',
        ])->assertRedirect();

        $product = Product::where('sku', '00123')->firstOrFail();
        $this->assertSame('Evalube 4T Runner 0.8', $product->name);
        $this->assertSame('Oli', $product->category->name);
        $this->assertNull($product->het);
        $this->assertNull($product->generalPrice());
        $this->assertSame(0, $product->stock);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('stock_batches', 0);

        $this->get("/products/{$product->id}")->assertOk()->assertSee('Belum diisi');
        $this->get('/products')->assertOk()->assertSee('HET belum diisi');
        $this->get('/products/create')->assertOk()->assertDontSee('Stok awal')->assertDontSee('name="het"', false);
    }

    public function test_product_without_het_cannot_be_sold_or_stocked_by_adjustment(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['name' => 'Barang Tanpa HET', 'het' => null]);

        $this->actingAs($admin)->get('/pos')->assertOk()->assertDontSee('Barang Tanpa HET');
        $this->post('/pos/cart', ['product_id' => $product->id])->assertSessionHasErrors('product_id');
        $this->assertSame([], session('pos.cart.items', []));

        $this->post("/products/{$product->id}/adjust", ['quantity' => 5, 'reason' => 'count_mismatch'])
            ->assertSessionHasErrors('quantity');
        $this->assertSame(0, $product->refresh()->stock);
    }

    public function test_het_is_optional_on_edit_until_it_is_set(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['sku' => 'A1', 'het' => null]);

        $category = $product->category_id;
        $this->actingAs($admin)->put("/products/{$product->id}", ['sku' => 'A1', 'name' => 'Gula', 'het' => '', 'category_id' => $category])
            ->assertSessionHasNoErrors();
        $this->assertNull($product->refresh()->het);

        $this->put("/products/{$product->id}", ['sku' => 'A1', 'name' => 'Gula', 'het' => '15.000', 'category_id' => $category])->assertSessionHasNoErrors();
        $this->assertSame(15000, $product->refresh()->het);

        $this->put("/products/{$product->id}", ['sku' => 'A1', 'name' => 'Gula', 'het' => '', 'category_id' => $category])->assertSessionHasErrors('het');
    }

    public function test_sku_must_be_unique(): void
    {
        Product::factory()->create(['sku' => 'A1']);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/products', ['sku' => 'A1', 'name' => 'X', 'het' => 1000])
            ->assertSessionHasErrors('sku');
    }

    public function test_admin_sets_general_price_as_pricelist_discount_or_rupiah_cut(): void
    {
        $product = Product::factory()->create(['het' => 80000]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put("/products/{$product->id}/selling-price", ['mode' => 'discount', 'general_discount_bp' => '2500'])->assertRedirect();
        $this->assertSame(60000, $product->fresh()->generalPrice());

        $this->put("/products/{$product->id}/selling-price", ['mode' => 'discount', 'general_discount_bp' => 'custom', 'general_discount_bp_custom' => '27,5'])->assertRedirect();
        $this->assertSame(2750, $product->fresh()->general_discount_bp);
        $this->assertSame(58000, $product->fresh()->generalPrice());

        $this->put("/products/{$product->id}/selling-price", ['mode' => 'cut', 'general_price_cut' => '10.000'])->assertSessionHasNoErrors();
        $this->assertSame(70000, $product->fresh()->generalPrice());
        $this->assertSame('−Rp 10.000', $product->fresh()->generalPriceRule());

        $this->put("/products/{$product->id}/selling-price", ['mode' => 'cut', 'general_price_cut' => '80.000'])->assertSessionHasErrors('general_price_cut');

        $this->put("/products/{$product->id}/selling-price", ['mode' => 'list'])->assertSessionHasNoErrors();
        $this->assertSame(80000, $product->fresh()->generalPrice());
        $this->assertNull($product->fresh()->general_price_cut);

        $this->actingAs(User::factory()->cashier()->create())
            ->put("/products/{$product->id}/selling-price", ['mode' => 'list'])->assertForbidden();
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
            'category_id' => $product->category_id,
            'stock' => 999,
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame('Nama baru', $product->name);
        $this->assertSame(7, $product->stock);
    }
}
