<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_customer_with_preset_or_typed_discount(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/customers', ['name' => 'Bengkel Jaya', 'default_discount_bp' => '4200'])->assertRedirect();
        $this->assertSame(4200, Customer::where('name', 'Bengkel Jaya')->firstOrFail()->default_discount_bp);

        $this->post('/customers', ['name' => 'Toko Khusus', 'default_discount_bp' => 'custom', 'default_discount_bp_custom' => '43,5'])->assertRedirect();
        $this->assertSame(4350, Customer::where('name', 'Toko Khusus')->firstOrFail()->default_discount_bp);

        $this->post('/customers', ['name' => 'Toko Lain', 'default_discount_bp' => 'custom', 'default_discount_bp_custom' => 'x'])
            ->assertSessionHasErrors('default_discount_bp');
        $this->post('/customers', ['name' => 'Bengkel Jaya', 'default_discount_bp' => '4000'])->assertSessionHasErrors('name');
    }

    public function test_admin_edits_and_deletes_saved_customer_price(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['het' => 80000]);
        $price = CustomerPrice::create([
            'customer_id' => $customer->id, 'product_id' => $product->id,
            'unit_price' => 41800, 'het' => 76000, 'discount_bp' => 4500,
        ]);

        $this->actingAs($admin)->get("/customers/{$customer->id}")->assertOk()->assertSee('HET berubah');

        $this->put("/customers/{$customer->id}/prices/{$price->id}", ['unit_price' => '46.000'])->assertRedirect();
        $price->refresh();
        $this->assertSame(46000, $price->unit_price);
        $this->assertSame(80000, $price->het);
        $this->assertNull($price->discount_bp);

        $this->delete("/customers/{$customer->id}/prices/{$price->id}")->assertRedirect();
        $this->assertDatabaseCount('customer_prices', 0);
    }

    public function test_price_of_other_customer_cannot_be_edited_through_wrong_url(): void
    {
        $admin = User::factory()->admin()->create();
        [$a, $b] = Customer::factory()->count(2)->create();
        $price = CustomerPrice::create([
            'customer_id' => $b->id, 'product_id' => Product::factory()->create()->id,
            'unit_price' => 1000, 'het' => 1000, 'discount_bp' => 0,
        ]);

        $this->actingAs($admin)->put("/customers/{$a->id}/prices/{$price->id}", ['unit_price' => 5])->assertNotFound();
    }
}
