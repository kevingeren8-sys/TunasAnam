<?php

namespace Tests\Feature;

use App\Enums\PriceSource;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Product $kampas;

    private Customer $bengkel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kampas = Product::factory()->withStock(50)->create(['het' => 76000, 'general_discount_bp' => 2500]);
        $this->bengkel = Customer::factory()->withDiscount(4000)->create(['name' => 'Bengkel Jaya']);
    }

    private function buy(User $user, ?Customer $customer, array $line = [], int $quantity = 1): Sale
    {
        $this->actingAs($user)->patch('/pos/customer', ['customer_id' => $customer?->id]);
        $this->post('/pos/cart', ['product_id' => $this->kampas->id, 'quantity' => $quantity]);

        if ($line !== []) {
            $this->patch("/pos/cart/{$this->kampas->id}", ['quantity' => $quantity, ...$line])->assertSessionHasNoErrors();
        }

        $this->post('/pos/checkout', ['paid' => 10_000_000])->assertSessionHasNoErrors();

        return Sale::latest('id')->firstOrFail();
    }

    public function test_general_sale_uses_general_price(): void
    {
        $sale = $this->buy(User::factory()->cashier()->create(), null);

        $item = $sale->items()->firstOrFail();
        $this->assertNull($sale->customer_id);
        $this->assertSame(57000, $item->unit_price);
        $this->assertSame(76000, $item->het);
        $this->assertSame(2500, $item->discount_bp);
        $this->assertSame(PriceSource::General, $item->price_source);
        $this->assertDatabaseCount('customer_prices', 0);
    }

    public function test_admin_price_is_saved_and_cashier_reuses_it_next_time(): void
    {
        $cashier = User::factory()->cashier()->create();

        $first = $this->buy(User::factory()->admin()->create(), $this->bengkel, ['discount' => 4500]);
        $this->assertSame($this->bengkel->id, $first->customer_id);
        $this->assertSame(41800, $first->items()->firstOrFail()->unit_price);
        $this->assertDatabaseHas('customer_prices', [
            'customer_id' => $this->bengkel->id,
            'product_id' => $this->kampas->id,
            'unit_price' => 41800,
            'het' => 76000,
            'discount_bp' => 4500,
        ]);

        $second = $this->buy($cashier, $this->bengkel);
        $item = $second->items()->firstOrFail();
        $this->assertSame(41800, $item->unit_price);
        $this->assertSame(PriceSource::CustomerPrice, $item->price_source);
    }

    public function test_price_follows_het_increase(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->buy(User::factory()->admin()->create(), $this->bengkel, ['discount' => 4500]);

        $this->kampas->update(['het' => 80000]);

        $this->assertSame(44000, $this->buy($cashier, $this->bengkel)->items()->firstOrFail()->unit_price);
    }

    public function test_cashier_cannot_type_manual_price(): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/cart', ['product_id' => $this->kampas->id]);

        $this->patch("/pos/cart/{$this->kampas->id}", ['quantity' => 1, 'price' => '40000'])->assertForbidden();
    }

    public function test_admin_manual_price_is_used_and_remembered(): void
    {
        $sale = $this->buy(User::factory()->admin()->create(), $this->bengkel, ['price' => '42.250']);

        $item = $sale->items()->firstOrFail();
        $this->assertSame(42250, $item->unit_price);
        $this->assertSame(PriceSource::Manual, $item->price_source);
        $this->assertDatabaseHas('customer_prices', ['customer_id' => $this->bengkel->id, 'unit_price' => 42250, 'discount_bp' => null]);
    }

    public function test_cashier_cannot_pick_a_discount(): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/cart', ['product_id' => $this->kampas->id]);

        $this->patch("/pos/cart/{$this->kampas->id}", ['quantity' => 1, 'discount' => 4500])->assertForbidden();
        $this->patch("/pos/cart/{$this->kampas->id}", ['quantity' => 3, 'discount' => ''])->assertSessionHasNoErrors();
        $this->assertSame(3, session('pos.cart')['items'][$this->kampas->id]['quantity']);
    }

    public function test_cashier_checkout_ignores_discounts_left_in_the_cart(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier)->withSession(['pos.cart' => [
            'customer_id' => $this->bengkel->id, 'rounded' => false,
            'items' => [$this->kampas->id => ['quantity' => 1, 'discount' => 9000, 'price' => 1000]],
        ]])->post('/pos/checkout', ['paid' => 100000])->assertSessionHasNoErrors();

        $this->assertSame(45600, Sale::firstOrFail()->items()->firstOrFail()->unit_price);
    }

    public function test_admin_can_type_discount_with_decimals(): void
    {
        $sale = $this->buy(User::factory()->admin()->create(), $this->bengkel, ['discount' => 'custom', 'discount_custom' => '37,5']);

        $item = $sale->items()->firstOrFail();
        $this->assertSame(3750, $item->discount_bp);
        $this->assertSame(47500, $item->unit_price); // 76.000 x 62,5%
        $this->assertSame(PriceSource::ChosenDiscount, $item->price_source);
    }

    public function test_invalid_typed_discount_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/pos/cart', ['product_id' => $this->kampas->id]);

        $this->patch("/pos/cart/{$this->kampas->id}", ['quantity' => 1, 'discount' => 'custom', 'discount_custom' => 'abc'])
            ->assertSessionHasErrors('discount');
        $this->patch("/pos/cart/{$this->kampas->id}", ['quantity' => 1, 'discount' => 'custom', 'discount_custom' => '120'])
            ->assertSessionHasErrors('discount');
        $this->patch("/pos/cart/{$this->kampas->id}", ['quantity' => 1, 'discount' => 'custom', 'discount_custom' => '12,345'])
            ->assertSessionHasErrors('discount');
    }

    public function test_switching_to_general_drops_customer_discount(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->patch('/pos/customer', ['customer_id' => $this->bengkel->id]);
        $this->post('/pos/cart', ['product_id' => $this->kampas->id]);
        $this->patch("/pos/cart/{$this->kampas->id}", ['quantity' => 1, 'discount' => 4200]);

        $this->patch('/pos/customer', ['customer_id' => null]);

        $this->assertNull(session('pos.cart')['items'][$this->kampas->id]['discount']);
    }

    public function test_rounding_button_rounds_unit_prices_up(): void
    {
        $product = Product::factory()->withStock(10)->create(['het' => 37500, 'general_discount_bp' => 0]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch('/pos/customer', ['customer_id' => $this->bengkel->id]);
        $this->post('/pos/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $this->patch("/pos/cart/{$product->id}", ['quantity' => 2, 'discount' => 4500]);
        $this->patch('/pos/rounding', ['rounded' => 1]);
        $this->post('/pos/checkout', ['paid' => 100000]);

        $sale = Sale::firstOrFail();
        $this->assertTrue($sale->rounded);
        $this->assertSame(21000, $sale->items()->firstOrFail()->unit_price);
        $this->assertSame(42000, $sale->total);
    }

    public function test_sale_stores_dpp_and_ppn_but_receipt_hides_tax(): void
    {
        $product = Product::factory()->withStock(5)->create(['het' => 111000, 'general_discount_bp' => 0]);
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->post('/pos/cart', ['product_id' => $product->id]);
        $this->post('/pos/checkout', ['paid' => 111000]);

        $sale = Sale::firstOrFail();
        $this->assertSame(100000, $sale->dpp);
        $this->assertSame(11000, $sale->tax_amount);

        $this->get("/sales/{$sale->id}")->assertOk()->assertDontSee('PPN')->assertDontSee('DPP')->assertSee('Umum');
    }

    public function test_pos_page_shows_customer_prices(): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->patch('/pos/customer', ['customer_id' => $this->bengkel->id]);

        $this->get('/pos')->assertOk()->assertSee('Rp 45.600')->assertSee('Bengkel Jaya');
    }
}
