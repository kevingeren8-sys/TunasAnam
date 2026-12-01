<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LowStockTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_sets_and_clears_minimum_stock_on_edit_form(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)
            ->put("/products/{$product->id}", ['sku' => $product->sku, 'name' => $product->name, 'het' => $product->het, 'category_id' => $product->category_id, 'min_stock' => '5'])
            ->assertSessionHasNoErrors();
        $this->assertSame(5, $product->fresh()->min_stock);

        $this->put("/products/{$product->id}", ['sku' => $product->sku, 'name' => $product->name, 'het' => $product->het, 'category_id' => $product->category_id, 'min_stock' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->min_stock);

        $this->put("/products/{$product->id}", ['sku' => $product->sku, 'name' => $product->name, 'het' => $product->het, 'category_id' => $product->category_id, 'min_stock' => '-1'])
            ->assertSessionHasErrors('min_stock');
    }

    public function test_list_shows_watched_products_at_or_below_minimum_biggest_shortage_first(): void
    {
        Product::factory()->withStock(3)->create(['name' => 'Kampas Rem', 'min_stock' => 5]);
        Product::factory()->create(['name' => 'Busi Habis', 'min_stock' => 10]);
        Product::factory()->withStock(4)->create(['name' => 'Spion Pas', 'min_stock' => 4]);
        Product::factory()->withStock(9)->create(['name' => 'Oli Aman', 'min_stock' => 5]);
        Product::factory()->withStock(0)->create(['name' => 'Tidak Dipantau']);

        $this->actingAs($this->admin)->get('/stock/low')
            ->assertOk()
            ->assertSeeInOrder(['Busi Habis', 'Kampas Rem', 'Spion Pas'])
            ->assertDontSee('Oli Aman')
            ->assertDontSee('Tidak Dipantau');
    }

    public function test_list_shows_last_supplier_and_dashboard_counts_low_products(): void
    {
        $product = Product::factory()->create(['name' => 'Kampas Rem', 'min_stock' => 5]);
        $supplier = Supplier::factory()->create(['name' => 'PT Sumber Part']);
        app(PurchaseService::class)->create([
            'supplier_id' => $supplier->id, 'invoice_number' => 'F-1', 'invoice_date' => now()->toDateString(),
            'tax_mode' => 'none', 'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 1000]],
        ], $this->admin);

        $this->actingAs($this->admin)->get('/stock/low')
            ->assertOk()
            ->assertSee('PT Sumber Part')
            ->assertSee(route('purchases.create', ['product_id' => $product->id]), false);

        $this->get('/dashboard')->assertSeeInOrder(['Stok menipis', '1 produk']);
        $this->get("/products/{$product->id}")->assertSee('Menipis');
    }

    public function test_admin_sets_many_minimums_at_once_per_product(): void
    {
        $oli = Product::factory()->inCategory('Oli')->withStock(30)->create(['name' => 'Oli Mesin']);
        $kampas = Product::factory()->withStock(4)->create(['name' => 'Kampas Rem', 'min_stock' => 10]);
        $busi = Product::factory()->withStock(50)->create(['name' => 'Busi']);

        $this->actingAs($this->admin)->get('/stock/minimum')
            ->assertOk()
            ->assertSeeInOrder(['Busi', 'Kampas Rem', 'Menipis', 'Oli Mesin'])
            ->assertSee('name="min_stock['.$oli->id.']"', false);

        $this->put('/stock/minimum', ['min_stock' => [$oli->id => '24', $kampas->id => '', $busi->id => '5']])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Stok minimum 3 produk disimpan.');

        $this->assertSame(24, $oli->fresh()->min_stock);
        $this->assertNull($kampas->fresh()->min_stock);
        $this->assertSame(5, $busi->fresh()->min_stock);

        $this->put('/stock/minimum', ['min_stock' => [$oli->id => '-1']])->assertSessionHasErrors('min_stock.'.$oli->id);
        $this->assertSame(24, $oli->fresh()->min_stock);

        // Oli 30 > 24, Busi 50 > 5, Kampas not watched: nothing is low.
        $this->get('/stock/low')->assertSee('Tidak ada stok yang menipis')->assertSee(route('stock.minimum'), false);
    }

    public function test_minimum_settings_filter_by_category_and_search(): void
    {
        Product::factory()->inCategory('Oli')->create(['name' => 'Oli Mesin']);
        Product::factory()->create(['name' => 'Kampas Rem', 'sku' => 'KMP-1']);

        $oli = Category::where('name', 'Oli')->value('id');
        $this->actingAs($this->admin)->get("/stock/minimum?category_id={$oli}")->assertSee('Oli Mesin')->assertDontSee('Kampas Rem');
        $this->get('/stock/minimum?q=kmp')->assertSee('Kampas Rem')->assertDontSee('Oli Mesin');
    }
}
