<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ReceivableService;
use App\Services\SaleService;
use App\Services\SalesReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReceivableTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    private Customer $bengkel;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashier = User::factory()->cashier()->create();
        $this->bengkel = Customer::factory()->create(['name' => 'Bengkel Jaya']);
        $this->product = Product::factory()->withStock(50)->create(['het' => 100000, 'general_discount_bp' => 0]);
    }

    private function checkoutAtTill(?Customer $customer, array $payment, int $quantity = 1): TestResponse
    {
        $this->actingAs($this->cashier)->patch('/pos/customer', ['customer_id' => $customer?->id]);
        $this->post('/pos/cart', ['product_id' => $this->product->id, 'quantity' => $quantity]);

        return $this->post('/pos/checkout', $payment);
    }

    private function creditSale(int $paid, int $quantity = 1): Sale
    {
        return app(SaleService::class)->checkout($this->cashier, [
            'customer_id' => $this->bengkel->id,
            'items' => [$this->product->id => ['quantity' => $quantity]],
        ], $paid, credit: true);
    }

    public function test_cashier_sells_on_credit_with_partial_payment(): void
    {
        $this->checkoutAtTill($this->bengkel, ['paid' => '30.000', 'credit' => '1'])->assertSessionHasNoErrors();

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertSame(100000, $sale->total);
        $this->assertSame(30000, $sale->paid);
        $this->assertSame(0, $sale->change);
        $this->assertSame(70000, $sale->balance);
        $this->assertSame([30000], $sale->payments()->pluck('amount')->all());
    }

    public function test_credit_sale_may_be_paid_nothing_now(): void
    {
        $this->checkoutAtTill($this->bengkel, ['paid' => '', 'credit' => '1'])->assertSessionHasNoErrors();

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertSame(100000, $sale->balance);
        $this->assertSame(0, $sale->payments()->count());
    }

    public function test_full_payment_records_one_payment_and_no_balance(): void
    {
        $this->checkoutAtTill($this->bengkel, ['paid' => '150.000'])->assertSessionHasNoErrors();

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertSame(50000, $sale->change);
        $this->assertSame(0, $sale->balance);
        $this->assertSame([100000], $sale->payments()->pluck('amount')->all());
    }

    public function test_short_payment_without_credit_is_rejected(): void
    {
        $this->checkoutAtTill($this->bengkel, ['paid' => '30.000'])->assertSessionHasErrors('paid');
        $this->assertSame(0, Sale::count());
    }

    public function test_walk_in_buyer_cannot_buy_on_credit(): void
    {
        $this->checkoutAtTill(null, ['paid' => '30.000', 'credit' => '1'])->assertSessionHasErrors('paid');
        $this->assertSame(0, Sale::count());
    }

    public function test_omzet_and_ppn_count_on_sale_date_whatever_is_paid(): void
    {
        $this->creditSale(0);

        $summary = app(SalesReportService::class)->summary(now()->startOfDay(), now()->endOfDay());
        $this->assertSame(100000, $summary->omzet);
        $this->assertSame(100000 - 90090, $summary->tax);
    }

    public function test_payment_pays_oldest_sales_first(): void
    {
        $this->travel(-40)->days();
        $old = $this->creditSale(20000);
        $this->travelBack();
        $new = $this->creditSale(0);

        $this->actingAs($this->cashier)
            ->post("/receivables/{$this->bengkel->id}/payments", ['amount' => '100.000', 'note' => 'Transfer BCA'])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/receivables/{$this->bengkel->id}");

        $this->assertSame(0, $old->fresh()->balance);
        $this->assertSame(80000, $new->fresh()->balance);
        $this->assertSame([20000, 80000], $old->payments()->orderBy('id')->pluck('amount')->all());
        $this->assertSame([20000], $new->payments()->pluck('amount')->all());
        $this->assertSame('Transfer BCA', $new->payments()->value('note'));
    }

    public function test_payment_above_balance_is_rejected(): void
    {
        $sale = $this->creditSale(0);

        $this->actingAs($this->cashier)
            ->post("/receivables/{$this->bengkel->id}/payments", ['amount' => '100.001'])
            ->assertSessionHasErrors('amount');

        $this->assertSame(100000, $sale->fresh()->balance);
    }

    public function test_receivables_page_lists_customers_oldest_first_with_age(): void
    {
        $other = Customer::factory()->create(['name' => 'Bengkel Baru']);
        $this->travel(-45)->days();
        $this->creditSale(0);
        $this->travelBack();
        app(SaleService::class)->checkout($this->cashier, [
            'customer_id' => $other->id, 'items' => [$this->product->id => ['quantity' => 1]],
        ], 0, credit: true);

        $this->actingAs($this->cashier)->get('/receivables')
            ->assertOk()
            ->assertSeeInOrder(['Bengkel Jaya', '45 hari', 'Bengkel Baru', '0 hari']);

        $this->assertSame(200000, app(ReceivableService::class)->total());
    }

    public function test_void_removes_sale_from_receivables_and_keeps_payments(): void
    {
        $sale = $this->creditSale(30000);
        app(SaleService::class)->void($sale, User::factory()->admin()->create());

        $this->assertSame(0, $sale->fresh()->balance);
        $this->assertSame(0, app(ReceivableService::class)->total());
        $this->assertSame(1, $sale->payments()->count());

        $this->actingAs(User::factory()->admin()->create())->get("/sales/{$sale->id}")
            ->assertOk()
            ->assertSee('Uang yang sudah diterima');
    }

    public function test_receipt_and_sales_list_show_balance(): void
    {
        $sale = $this->creditSale(30000);

        app(ReceivableService::class)->receive($this->bengkel, 20000, $this->cashier);

        $this->actingAs($this->cashier)->get("/sales/{$sale->id}")->assertOk()
            ->assertSeeInOrder(['Sudah dibayar', 'Rp 50.000', 'Sisa tagihan', 'Rp 50.000']);
        $this->actingAs($this->cashier)->get("/sales/{$sale->id}/print")->assertOk()
            ->assertSeeInOrder(['Sudah dibayar', 'Rp 50.000', 'Sisa tagihan', 'Rp 50.000']);
        $this->actingAs($this->cashier)->get("/sales/{$sale->id}/print")->assertOk()->assertSee('Sisa tagihan');
        $this->actingAs($this->cashier)->get('/sales?unpaid=1')->assertOk()->assertSee($sale->invoice_number);

        $paid = app(SaleService::class)->checkout($this->cashier, ['items' => [$this->product->id => ['quantity' => 1]]], 100000);
        $this->actingAs($this->cashier)->get('/sales?unpaid=1')->assertDontSee($paid->invoice_number);
    }

    public function test_both_roles_can_open_receivable_pages(): void
    {
        foreach ([User::factory()->admin()->create(), $this->cashier] as $user) {
            $this->actingAs($user)->get('/receivables')->assertOk();
            $this->actingAs($user)->get("/receivables/{$this->bengkel->id}")->assertOk();
        }
    }

    public function test_dashboard_shows_total_receivables(): void
    {
        $this->creditSale(25000);

        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('Total piutang')
            ->assertSee('Rp 75.000');
    }
}
