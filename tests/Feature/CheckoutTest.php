<?php

namespace Tests\Feature;

use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_checks_out_cart(): void
    {
        $cashier = User::factory()->cashier()->create();
        $mie = Product::factory()->withStock(10)->create(['het' => 3500]);
        $teh = Product::factory()->withStock(5)->create(['het' => 5000]);

        $this->actingAs($cashier)
            ->post('/pos/cart', ['product_id' => $mie->id, 'quantity' => 3])
            ->assertRedirect();
        $this->post('/pos/cart', ['product_id' => $teh->id]);

        $response = $this->post('/pos/checkout', ['paid' => '20.000']);

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.show', $sale));

        $this->assertSame(15500, $sale->total);
        $this->assertSame(20000, $sale->paid);
        $this->assertSame(4500, $sale->change);
        $this->assertSame(SaleStatus::Completed, $sale->status);
        $this->assertTrue($sale->user->is($cashier));
        $this->assertStringStartsWith('INV-', $sale->invoice_number);

        $this->assertSame(7, $mie->fresh()->stock);
        $this->assertSame(4, $teh->fresh()->stock);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'product_id' => $mie->id, 'quantity' => 3, 'unit_price' => 3500, 'subtotal' => 10500]);
        $this->assertDatabaseHas('stock_movements', ['sale_id' => $sale->id, 'product_id' => $mie->id, 'type' => StockMovementType::Sale->value, 'quantity' => -3, 'stock_after' => 7]);
        $this->assertDatabaseHas('stock_movements', ['sale_id' => $sale->id, 'product_id' => $teh->id, 'type' => StockMovementType::Sale->value, 'quantity' => -1, 'stock_after' => 4]);

        $this->get('/pos')->assertDontSee('Kembalian:'); // cart is empty after checkout
    }

    public function test_checkout_rejected_when_stock_insufficient(): void
    {
        $product = Product::factory()->withStock(2)->create(['het' => 1000]);

        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/cart', ['product_id' => $product->id, 'quantity' => 3]);

        $this->post('/pos/checkout', ['paid' => 10000])->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_checkout_rejected_when_payment_too_low(): void
    {
        $product = Product::factory()->withStock(5)->create(['het' => 10000]);

        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/cart', ['product_id' => $product->id]);

        $this->post('/pos/checkout', ['paid' => 5000])->assertSessionHasErrors('paid');

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_checkout_with_empty_cart_is_rejected(): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/checkout', ['paid' => 1000])
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_price_change_does_not_alter_old_sale(): void
    {
        $product = Product::factory()->withStock(5)->create(['het' => 2000, 'name' => 'Kopi']);

        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/cart', ['product_id' => $product->id]);
        $this->post('/pos/checkout', ['paid' => 2000]);

        $product->update(['het' => 9000, 'name' => 'Kopi Susu']);

        $item = Sale::firstOrFail()->items()->firstOrFail();
        $this->assertSame(2000, $item->unit_price);
        $this->assertSame('Kopi', $item->product_name);
    }

    public function test_cart_quantity_can_be_updated_and_removed(): void
    {
        $product = Product::factory()->withStock(5)->create(['name' => 'Roti Tawar']);

        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/cart', ['product_id' => $product->id]);
        $this->patch("/pos/cart/{$product->id}", ['quantity' => 4]);
        $this->assertSame(4, session('pos.cart')['items'][$product->id]['quantity']);

        $this->delete("/pos/cart/{$product->id}");
        $this->assertSame([], session('pos.cart')['items']);
    }

    public function test_product_tile_shows_quantity_already_in_cart(): void
    {
        $inCart = Product::factory()->withStock(10)->create(['name' => 'Kampas Rem', 'het' => 25000]);
        Product::factory()->withStock(10)->create(['name' => 'Busi', 'het' => 15000]);

        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/cart', ['product_id' => $inCart->id, 'quantity' => 3]);

        $this->get('/pos')
            ->assertOk()
            ->assertSeeText('3 di keranjang')
            ->assertSeeTextInOrder(['Kampas Rem', '3 di keranjang'])
            ->assertDontSeeText('1 di keranjang');
    }

    public function test_cart_line_shows_stock_left_after_the_sale(): void
    {
        $product = Product::factory()->withStock(5)->create(['het' => 10000]);

        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/cart', ['product_id' => $product->id, 'quantity' => 3]);
        $this->get('/pos')->assertSeeText('Stok 5 · sisa 2 setelah terjual');

        $this->patch("/pos/cart/{$product->id}", ['quantity' => 5]);
        $this->get('/pos')->assertSeeText('sisa 0 setelah terjual (habis)');

        $this->patch("/pos/cart/{$product->id}", ['quantity' => 7]);
        $this->get('/pos')->assertSeeText('Stok hanya 5 (kurang 2)');
    }
}
