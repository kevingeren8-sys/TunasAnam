<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierAndInputVatTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_and_updates_supplier(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/suppliers/create')->assertOk()
            ->assertSee('Alamat')->assertDontSee('NPWP')->assertDontSee('tempo');

        $this->post('/suppliers', ['name' => 'CV Sumber Jaya Motor', 'address' => 'Jl. Gunung Sahari 12, Jakarta'])
            ->assertRedirect(route('suppliers.index'));
        $supplier = Supplier::where('name', 'CV Sumber Jaya Motor')->firstOrFail();
        $this->assertSame('Jl. Gunung Sahari 12, Jakarta', $supplier->address);

        $this->put("/suppliers/{$supplier->id}", ['name' => 'CV Sumber Jaya Motor', 'phone' => '0812'])
            ->assertRedirect(route('suppliers.index'));
        $this->assertSame('0812', $supplier->fresh()->phone);

        $this->post('/suppliers', ['name' => 'CV Sumber Jaya Motor'])->assertSessionHasErrors('name');
    }

    public function test_input_vat_report_sums_per_month(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $supplier = Supplier::factory()->create();
        $service = app(PurchaseService::class);

        foreach ([['F-1', 100000, 'exclusive'], ['F-2', 50000, 'exclusive'], ['F-3', 70000, 'none']] as [$invoice, $price, $mode]) {
            $service->create([
                'supplier_id' => $supplier->id,
                'invoice_number' => $invoice,
                'invoice_date' => now()->startOfMonth()->toDateString(),
                'tax_mode' => $mode,
                'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => $price]],
            ], $admin);
        }

        $response = $this->actingAs($admin)
            ->get('/reports/input-vat?year='.now()->year.'&month='.now()->month)
            ->assertOk();

        $months = $response->viewData('months');
        $current = $months->firstWhere('month', now()->month);
        $this->assertSame(2, $current->count);
        $this->assertSame(150000, $current->subtotal);
        $this->assertSame(16500, $current->tax_amount);
        $response->assertSee('F-1')->assertSee('F-2')->assertDontSee('F-3');
    }
}
