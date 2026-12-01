<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\SalesReportService;
use Carbon\CarbonImmutable;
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
        $this->sellOn('2026-11-23 09:00:00', 2);             // same month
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

        // Owner's view: bought at 60.000 + PPN = 66.600, sold at 111.000.
        $this->assertSame(66600, $periods['today']->modal);
        $this->assertSame(44400, $periods['today']->untung);
        $this->assertSame(40.0, $periods['today']->untung_margin);
        $this->assertSame(5 * 66600, $periods['year']->modal);

        $this->assertSame(['today', 'month', 'year'], array_keys($periods));
        $this->assertSame(444000, $periods['month']->omzet);
        $this->assertSame(555000, $periods['year']->omzet);
        $this->assertSame(200000, $periods['year']->profit);
    }

    public function test_modal_is_the_invoice_purchase_price_of_the_units_sold(): void
    {
        $product = Product::factory()->withStock(1, 9000)->create(['het' => 200000]);
        foreach ([['F-2', 'inclusive', 44020], ['F-3', 'exclusive', 40000], ['F-4', 'none', 41000]] as [$number, $mode, $price]) {
            app(PurchaseService::class)->create([
                'supplier_id' => Supplier::factory()->create()->id, 'invoice_number' => $number, 'invoice_date' => '2026-11-01',
                'tax_mode' => $mode, 'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => $price]],
            ], $this->admin);
        }

        $sale = $this->sellOnProduct($product, 4);

        // FIFO: opening stock 9.000 + 44.020 (incl. PPN) + 44.400 (40.000 + PPN) + 41.000 (no PPN).
        $summary = app(SalesReportService::class)->summary(now()->startOfDay(), now()->endOfDay());
        $this->assertSame(138420, $summary->modal);
        $this->assertSame($sale->total - 138420, $summary->untung);
    }

    private function sellOnProduct(Product $product, int $quantity): Sale
    {
        return app(SaleService::class)->checkout($this->admin, ['items' => [$product->id => ['quantity' => $quantity]]], $product->het * $quantity);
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
        // Bought at 60.000 + PPN = 66.600 each: 333.000 − 3 x 66.600.
        $this->assertSame(133200, $day->untung);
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

    public function test_by_source_splits_sales_by_purchase_invoice_tax_mode(): void
    {
        // 5 more units from a supplier without PPN; FIFO sells the 20 PPN units first.
        app(PurchaseService::class)->create([
            'supplier_id' => Supplier::factory()->create()->id,
            'invoice_number' => 'F-2',
            'invoice_date' => '2026-11-02',
            'tax_mode' => 'none',
            'items' => [['product_id' => $this->product->id, 'quantity' => 5, 'unit_price' => 50000]],
        ], $this->admin);
        $opening = Product::factory()->withStock(3, 1000)->create(['het' => 11100, 'general_discount_bp' => 0]);

        $this->sellOn('2026-11-20 10:00:00', 22);
        Carbon::setTestNow('2026-11-21 10:00:00');
        app(SaleService::class)->checkout($this->admin, ['items' => [$opening->id => ['quantity' => 1]]], 11100);
        $voided = app(SaleService::class)->checkout($this->admin, ['items' => [$opening->id => ['quantity' => 1]]], 11100);
        app(SaleService::class)->void($voided, $this->admin);
        Carbon::setTestNow('2026-11-25 10:00:00');

        $reports = app(SalesReportService::class);
        $from = CarbonImmutable::parse('2026-11-01');
        $groups = $reports->bySource($from, $from->endOfMonth());

        $this->assertSame([2220000, 2000000, 220000, 1200000, 800000], [$groups['ppn']->omzet, $groups['ppn']->dpp, $groups['ppn']->tax, $groups['ppn']->hpp, $groups['ppn']->profit]);
        $this->assertSame([222000, 200000, 22000, 100000, 100000], [$groups['non_ppn']->omzet, $groups['non_ppn']->dpp, $groups['non_ppn']->tax, $groups['non_ppn']->hpp, $groups['non_ppn']->profit]);
        $this->assertSame([11100, 10000, 1000, 9000], [$groups['other']->omzet, $groups['other']->dpp, $groups['other']->hpp, $groups['other']->profit]);

        $summary = $reports->summary($from, $from->endOfMonth());
        foreach (['omzet', 'dpp', 'tax', 'hpp', 'profit'] as $field) {
            $this->assertSame($summary->{$field}, $groups->sum($field), $field);
        }

        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSeeInOrder(['Pajak per asal barang', 'Laba setelah PPN', 'Faktur dengan PPN (supplier PKP)', 'Rp 2.220.000', 'Faktur tanpa PPN (supplier non-PKP)', 'Rp 222.000', 'Lainnya (stok awal / penyesuaian)', 'Total']);
    }

    public function test_by_source_totals_match_when_rounding_splits_unevenly(): void
    {
        app(PurchaseService::class)->create([
            'supplier_id' => Supplier::factory()->create()->id,
            'invoice_number' => 'F-3',
            'invoice_date' => '2026-11-02',
            'tax_mode' => 'none',
            'items' => [['product_id' => $this->product->id, 'quantity' => 7, 'unit_price' => 333]],
        ], $this->admin);
        $this->product->update(['het' => 99999]);

        Carbon::setTestNow('2026-11-24 10:00:00');
        app(SaleService::class)->checkout($this->admin, ['items' => [$this->product->id => ['quantity' => 23, 'price' => 4321]]], 1000000);
        Carbon::setTestNow('2026-11-25 10:00:00');

        $reports = app(SalesReportService::class);
        $from = CarbonImmutable::parse('2026-11-01');
        $groups = $reports->bySource($from, $from->endOfMonth());
        $summary = $reports->summary($from, $from->endOfMonth());

        foreach (['omzet', 'dpp', 'tax', 'hpp', 'profit'] as $field) {
            $this->assertSame($summary->{$field}, $groups->sum($field), $field);
        }
        $this->assertSame(3 * 4321, $groups['non_ppn']->omzet);
    }

    public function test_dashboard_page_renders_for_admin(): void
    {
        $this->sellOn('2026-11-25 09:00:00');

        $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp 111.000')
            ->assertSeeInOrder(['Total Penjualan', 'Rp 111.000', 'Modal', 'Rp 66.600', 'Keuntungan', 'Rp 44.400', '40,0% dari omzet'])
            ->assertSee('PPN lebih bayar')
            ->assertSee('Grafik omzet dan untung harian', false)
            ->assertSeeInOrder(['Omzet & untung harian', 'untung Rp 44.400', 'Omzet per kategori', 'Aftermarket', 'Rp 111.000', 'Rp 66.600', 'Rp 44.400']);

        $this->get('/dashboard?month=2026-10')->assertOk()->assertSee('Belum ada penjualan di bulan ini.');
    }

    public function test_home_sends_admin_to_dashboard_and_cashier_to_pos(): void
    {
        $this->actingAs($this->admin)->get('/')->assertRedirect(route('dashboard'));
        $this->actingAs(User::factory()->cashier()->create())->get('/')->assertRedirect(route('pos.index'));
    }
}
