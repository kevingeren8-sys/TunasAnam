<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_customer_with_discount_per_category(): void
    {
        $admin = User::factory()->admin()->create();
        $aftermarket = Category::where('name', 'Aftermarket')->value('id');
        $genuine = Category::where('name', 'Genuine')->value('id');
        $ban = Category::where('name', 'Ban')->value('id');
        $oli = Category::where('name', 'Oli')->value('id');

        $this->actingAs($admin)->post('/customers', [
            'name' => 'Bengkel Jaya',
            'address' => "Jl. Raya Cengkareng 5\nJakarta Barat",
            "discount_{$aftermarket}" => '4200',
            "discount_{$genuine}" => 'custom', "discount_{$genuine}_custom" => '17,5',
            "discount_{$ban}" => '',
            "discount_{$oli}" => '5000',
        ])->assertRedirect();

        $customer = Customer::where('name', 'Bengkel Jaya')->firstOrFail();
        $this->assertSame("Jl. Raya Cengkareng 5\nJakarta Barat", $customer->address);
        $this->assertSame(
            [$aftermarket => 4200, $genuine => 1750],
            $customer->categoryDiscounts()->pluck('discount_bp', 'category_id')->all(),
        );
        $this->assertSame('Aftermarket 42% · Genuine 17,5%', $customer->discountSummary());

        $this->put("/customers/{$customer->id}", ['name' => 'Bengkel Jaya', "discount_{$aftermarket}" => '', "discount_{$ban}" => '3000'])
            ->assertRedirect();
        $this->assertSame([$ban => 3000], $customer->categoryDiscounts()->pluck('discount_bp', 'category_id')->all());

        $this->post('/customers', ['name' => 'Toko Lain', "discount_{$aftermarket}" => 'custom', "discount_{$aftermarket}_custom" => 'x'])
            ->assertSessionHasErrors("discount_{$aftermarket}");
        $this->post('/customers', ['name' => 'Bengkel Jaya'])->assertSessionHasErrors('name');

        $this->get('/customers/create')->assertOk()->assertSee('Genuine')->assertSee('Tanpa diskon')->assertDontSee("discount_{$oli}");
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
