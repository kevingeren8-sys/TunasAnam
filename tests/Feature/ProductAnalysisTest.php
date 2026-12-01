<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ProductAnalysisService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /** Stock bought 200 days ago, so it is old enough to count as dead stock. */
    private function oldProduct(string $name, int $stock, int $unitCost, int $het = 11100): Product
    {
        $this->travel(-200)->days();
        $product = Product::factory()->withStock($stock, $unitCost)->create(['name' => $name, 'het' => $het]);
        $this->travelBack();

        return $product;
    }

    private function sell(Product $product, int $quantity): Sale
    {
        return app(SaleService::class)->checkout($this->admin, ['items' => [$product->id => ['quantity' => $quantity]]], $product->het * $quantity);
    }

    public function test_fast_movers_rank_by_units_sold_in_period_with_untung(): void
    {
        $kampas = $this->oldProduct('Kampas Rem', 50, 5000);
        $busi = $this->oldProduct('Busi', 50, 5000);
        $oli = $this->oldProduct('Oli Lama', 50, 5000);

        $this->sell($kampas, 5);
        $this->sell($busi, 2);
        $this->sell($kampas, 1);
        $this->travel(-45)->days();
        $this->sell($oli, 10);
        $this->travelBack();

        $rows = app(ProductAnalysisService::class)->fastMovers(30);
        $this->assertSame(['Kampas Rem', 'Busi'], $rows->pluck('product.name')->all());

        // 6 x 11.100 = 66.600; opening stock cost 6 x 5.000 = 30.000; untung = omzet − modal.
        $this->assertSame(6, $rows[0]->quantity);
        $this->assertSame(66600, $rows[0]->omzet);
        $this->assertSame(30000, $rows[0]->modal);
        $this->assertSame(36600, $rows[0]->untung);
        $this->assertSame(55.0, $rows[0]->margin);

        $this->assertSame(['Oli Lama', 'Kampas Rem', 'Busi'], app(ProductAnalysisService::class)->fastMovers(90)->pluck('product.name')->all());
    }

    public function test_voided_sales_are_not_counted(): void
    {
        $kampas = $this->oldProduct('Kampas Rem', 10, 5000);
        app(SaleService::class)->void($this->sell($kampas, 3), $this->admin);

        $this->assertCount(0, app(ProductAnalysisService::class)->fastMovers(30));
        $this->assertCount(1, app(ProductAnalysisService::class)->deadStock(90));
    }

    public function test_dead_stock_lists_unsold_old_stock_by_capital_tied_up(): void
    {
        $this->oldProduct('Spion Mahal', 4, 50000);
        $this->oldProduct('Baut Murah', 100, 200);
        $sold = $this->oldProduct('Kampas Laku', 10, 5000);
        $this->sell($sold, 1);
        $this->oldProduct('Habis', 0, 1000);
        Product::factory()->withStock(5, 9000)->create(['name' => 'Baru Masuk']);

        $this->travel(-100)->days();
        $slow = $this->oldProduct('Terakhir Laku Lama', 10, 1000);
        $this->travelBack();
        $this->travel(-120)->days();
        $this->sell($slow, 1);
        $this->travelBack();

        $rows = app(ProductAnalysisService::class)->deadStock(90);

        $this->assertSame(['Spion Mahal', 'Baut Murah', 'Terakhir Laku Lama'], $rows->pluck('product.name')->all());
        $this->assertSame(200000, $rows[0]->capital);
        $this->assertNull($rows[0]->last_sold_at);
        $this->assertNotNull($rows[2]->last_sold_at);
        $this->assertSame(229000, app(ProductAnalysisService::class)->deadStockCapital(90));
    }

    public function test_report_page_and_dashboard_line(): void
    {
        $kampas = $this->oldProduct('Kampas Rem', 10, 5000);
        $this->oldProduct('Spion Mahal', 4, 50000);
        $this->sell($kampas, 2);

        $this->actingAs($this->admin)->get('/reports/products')
            ->assertOk()
            ->assertSeeInOrder(['Barang laris', 'Kampas Rem', 'Barang mati', 'Spion Mahal', 'Rp 200.000', 'Belum pernah']);

        $this->get('/reports/products?days=90&dead=180')->assertOk()->assertSee('180 hari');
        $this->get('/reports/products?days=7&dead=1')->assertOk()->assertSee('30 hari');

        $this->get('/dashboard')->assertSeeInOrder(['Modal di barang mati', 'Rp 200.000']);
    }
}
