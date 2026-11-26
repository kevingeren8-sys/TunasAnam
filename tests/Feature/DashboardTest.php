<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\SalesReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-25 10:00:00');

        $this->admin = User::factory()->admin()->create();
        // HET 111.000 so DPP of one unit is exactly 100.000.
        $this->product = Product::factory()->create(['het' => 111000, 'general_discount_bp' => 0]);

        app(PurchaseService::class)->create([
            'supplier_id' => Supplier::factory()->create()->id,
            'invoice_number' => 'F-1',
            'invoice_date' => '2026-11-01',
            'tax_mode' => 'exclusive',
            'items' => [['product_id' => $this->product->id, 'quantity' => 20, 'unit_price' => 60000]],
        ], $this->admin);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sellOn(string $datetime, int $quantity = 1): Sale
    {
        Carbon::setTestNow($datetime);
        $sale = app(SaleService::class)->checkout($this->admin, ['items' => [$this->product->id => ['quantity' => $quantity]]], 111000 * $quantity);
        Carbon::setTestNow('2026-11-25 10:00:00');

        return $sale;
    }

    public function test_periods_sum_omzet_and_profit_and_skip_voided_sales(): void
    {
        $this->sellOn('2026-11-25 09:00:00');                // today, Wednesday
        $this->sellOn('2026-11-23 09:00:00', 2);             // Monday, same week
        $this->sellOn('2026-11-10 09:00:00');                // same month
        $this->sellOn('2026-02-10 09:00:00');                // same year
        $voided = $this->sellOn('2026-11-25 08:00:00', 3);
        app(SaleService::class)->void($voided, $this->admin);

        $periods = app(SalesReportService::class)->periods(now());

        $this->assertSame(1, $periods['today']->transactions);
        $this->assertSame(111000, $periods['today']->omzet);
        $this->assertSame(100000, $periods['today']->dpp);
        $this->assertSame(60000, $periods['today']->hpp);
        $this->assertSame(40000, $periods['today']->profit);
        $this->assertSame(40.0, $periods['today']->margin);

        $this->assertSame(333000, $periods['week']->omzet);
        $this->assertSame(120000, $periods['week']->profit);
        $this->assertSame(444000, $periods['month']->omzet);
        $this->assertSame(555000, $periods['year']->omzet);
        $this->assertSame(200000, $periods['year']->profit);
    }

    public function test_daily_series_has_every_day_of_month(): void
    {
        $this->sellOn('2026-11-23 09:00:00', 2);
        $this->sellOn('2026-11-23 15:00:00');

        $daily = app(SalesReportService::class)->daily(Carbon::parse('2026-11-01'));

        $this->assertCount(30, $daily);
        $day = $daily->first(fn ($d) => $d->date->day === 23);
        $this->assertSame(2, $day->transactions);
        $this->assertSame(333000, $day->omzet);
        $this->assertSame(120000, $day->profit);
        $this->assertSame(0, $daily->first()->omzet);
    }

    public function test_vat_compares_output_and_input(): void
    {
        $this->sellOn('2026-11-20 09:00:00', 2);

        $vat = app(SalesReportService::class)->vat(Carbon::parse('2026-11-01'));

        $this->assertSame(22000, $vat->output);
        $this->assertSame(132000, $vat->input); // 11% of 20 x 60.000
        $this->assertSame(-110000, $vat->net);
    }

    public function test_dashboard_page_renders_for_admin(): void
    {
        $this->sellOn('2026-11-25 09:00:00');

        $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp 111.000')
            ->assertSeeInOrder(['omzet termasuk PPN', 'Omzet tanpa PPN (DPP)', 'Rp 100.000', 'PPN keluaran', 'Rp 11.000', 'Modal (HPP)', 'Rp 60.000', 'Laba kotor', 'Rp 40.000'])
            ->assertSee('PPN lebih bayar')
            ->assertSee('Grafik omzet dan laba kotor harian', false);

        $this->get('/dashboard?month=2026-10')->assertOk()->assertSee('Belum ada penjualan di bulan ini.');
    }

    public function test_home_sends_admin_to_dashboard_and_cashier_to_pos(): void
    {
        $this->actingAs($this->admin)->get('/')->assertRedirect(route('dashboard'));
        $this->actingAs(User::factory()->cashier()->create())->get('/')->assertRedirect(route('pos.index'));
    }
}
