<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceGuardTest extends TestCase
{
    use RefreshDatabase;

    private Product $genuine;

    private Customer $bengkel;

    protected function setUp(): void
    {
        parent::setUp();

        // Cost 72.072 (HET 100.000 - 20% incl. PPN). Customer's Aftermarket discount 40% -> 60.000 incl. PPN -> DPP 54.054.
        $this->genuine = Product::factory()->withStock(10, unitCost: 72072)->create(['name' => 'Kampas Genuine', 'het' => 100000]);
        $this->bengkel = Customer::factory()->withDiscount(4000)->create();
    }

    private function fillCart(User $user): void
    {
        $this->actingAs($user)->patch('/pos/customer', ['customer_id' => $this->bengkel->id]);
        $this->post('/pos/cart', ['product_id' => $this->genuine->id]);
    }

    public function test_cashier_cannot_sell_and_message_does_not_mention_cost(): void
    {
        $this->fillCart(User::factory()->cashier()->create());

        $this->get('/pos')
            ->assertSee('Harga perlu persetujuan admin')
            ->assertDontSee('modal')
            ->assertDontSee('72.072');

        $this->post('/pos/checkout', ['paid' => 100000])
            ->assertSessionHasErrors(['cart' => 'Harga Kampas Genuine perlu persetujuan admin.']);

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(10, $this->genuine->fresh()->stock);
    }

    public function test_admin_sees_cost_and_can_sell_below_it(): void
    {
        $this->fillCart(User::factory()->admin()->create());

        // The admin's screen is in the office: cost is shown there.
        $this->get('/pos')->assertSeeInOrder(['Modal', 'Rp 72.072', '/unit', 'selisih', '-Rp 12.072', 'Cek harga']);

        $this->post('/pos/checkout', ['paid' => 100000])->assertSessionHasNoErrors();
        $this->assertSame(60000, Sale::firstOrFail()->total);
    }

    public function test_price_above_cost_passes_for_cashier(): void
    {
        $this->genuine->update(['general_discount_bp' => 0]);

        $this->actingAs(User::factory()->cashier()->create())
            ->post('/pos/cart', ['product_id' => $this->genuine->id]);

        $this->get('/pos')->assertDontSee('Harga perlu persetujuan admin');
        $this->post('/pos/checkout', ['paid' => 100000])->assertSessionHasNoErrors();
    }
}
