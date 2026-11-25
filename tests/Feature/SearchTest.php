<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_search_matches_sku_or_name_and_is_limited(): void
    {
        Product::factory()->count(25)->create(['name' => 'Kampas Rem Varian']);
        Product::factory()->create(['sku' => '06455-K59-A71', 'name' => 'Kampas Depan', 'het' => 76000]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->getJson('/search/products?q=kampas')
            ->assertOk()
            ->assertJsonCount(20, 'results');

        $this->getJson('/search/products?q=k59')
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.label', '06455-K59-A71 · Kampas Depan')
            ->assertJsonPath('results.0.het', 76000);
    }

    public function test_supplier_search_is_admin_only(): void
    {
        Supplier::factory()->create(['name' => 'PT Mitra Sparepart']);

        $this->actingAs(User::factory()->admin()->create())
            ->getJson('/search/suppliers?q=mitra')
            ->assertJsonPath('results.0.label', 'PT Mitra Sparepart');

        $this->actingAs(User::factory()->cashier()->create())->getJson('/search/suppliers?q=mitra')->assertForbidden();
        $this->getJson('/search/products?q=a')->assertForbidden();
    }

    public function test_cashier_can_search_customers(): void
    {
        Customer::factory()->create(['name' => 'Bengkel Jaya Motor', 'default_discount_bp' => 4350, 'phone' => null]);

        $this->actingAs(User::factory()->cashier()->create())
            ->getJson('/search/customers?q=jaya')
            ->assertOk()
            ->assertJsonPath('results.0.label', 'Bengkel Jaya Motor')
            ->assertJsonPath('results.0.detail', 'diskon 43,5%');
    }

    public function test_guest_cannot_search(): void
    {
        $this->getJson('/search/customers?q=a')->assertUnauthorized();
    }

    public function test_sales_can_be_searched_by_invoice_or_customer_name(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->withStock(10)->create(['het' => 50000]);
        $jaya = Customer::factory()->create(['name' => 'Bengkel Jaya Motor']);
        $service = app(SaleService::class);

        $withCustomer = $service->checkout($admin, ['customer_id' => $jaya->id, 'items' => [$product->id => ['quantity' => 1]]], 100000);
        $walkIn = $service->checkout($admin, ['items' => [$product->id => ['quantity' => 1]]], 100000);

        $this->actingAs($admin)->get('/sales?q=jaya')
            ->assertSee($withCustomer->invoice_number)
            ->assertDontSee($walkIn->invoice_number);

        $this->get('/sales?q='.strtolower($walkIn->invoice_number))
            ->assertSee($walkIn->invoice_number)
            ->assertDontSee($withCustomer->invoice_number);

        $this->assertSame(2, Sale::count());
    }
}
