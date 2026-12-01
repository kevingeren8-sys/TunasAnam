<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PayableService;
use App\Services\PurchaseService;
use App\Services\SalesReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PayableTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Supplier $supplier;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->supplier = Supplier::factory()->create(['name' => 'PT Sumber Part']);
        $this->product = Product::factory()->create(['het' => 20000]);
    }

    /** Invoice of 10 x Rp 10.000, no PPN: total Rp 100.000. */
    private function postPurchase(array $payment = [], string $number = 'F-1'): TestResponse
    {
        return $this->actingAs($this->admin)->post('/purchases', [
            'supplier_id' => $this->supplier->id,
            'invoice_number' => $number,
            'invoice_date' => now()->toDateString(),
            'tax_mode' => 'none',
            'items' => [['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => '10.000']],
            ...$payment,
        ]);
    }

    private function creditPurchase(string $number, int $paidNow, ?string $dueDate): Purchase
    {
        return app(PurchaseService::class)->create([
            'supplier_id' => $this->supplier->id,
            'invoice_number' => $number,
            'invoice_date' => now()->subDays(40)->toDateString(),
            'tax_mode' => 'none',
            'payment_type' => 'credit',
            'paid_now' => $paidNow,
            'due_date' => $dueDate,
            'items' => [['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => 10000]],
        ], $this->admin);
    }

    public function test_paid_invoice_is_settled_with_one_payment(): void
    {
        $this->postPurchase()->assertSessionHasNoErrors();

        $purchase = Purchase::firstOrFail();
        $this->assertSame(0, $purchase->balance);
        $this->assertNull($purchase->due_date);
        $this->assertSame([100000], $purchase->payments()->pluck('amount')->all());
    }

    public function test_credit_invoice_keeps_balance_and_due_date(): void
    {
        $due = now()->addDays(30)->toDateString();
        $this->postPurchase(['payment_type' => 'credit', 'paid_now' => '25.000', 'due_date' => $due])->assertSessionHasNoErrors();

        $purchase = Purchase::firstOrFail();
        $this->assertSame(75000, $purchase->balance);
        $this->assertSame($due, $purchase->due_date->toDateString());
        $this->assertSame([25000], $purchase->payments()->pluck('amount')->all());
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_credit_invoice_may_pay_nothing_now(): void
    {
        $this->postPurchase(['payment_type' => 'credit', 'paid_now' => '', 'due_date' => now()->addDays(7)->toDateString()])
            ->assertSessionHasNoErrors();

        $this->assertSame(100000, Purchase::firstOrFail()->balance);
        $this->assertSame(0, Purchase::firstOrFail()->payments()->count());
    }

    public function test_credit_invoice_needs_due_date_and_cannot_overpay(): void
    {
        $this->postPurchase(['payment_type' => 'credit'])->assertSessionHasErrors('due_date');
        $this->postPurchase(['payment_type' => 'credit', 'due_date' => now()->subDay()->toDateString()])->assertSessionHasErrors('due_date');
        $this->postPurchase(['payment_type' => 'credit', 'paid_now' => '100.001', 'due_date' => now()->toDateString()])->assertSessionHasErrors('paid_now');

        $this->assertSame(0, Purchase::count());
        $this->assertSame(0, $this->product->fresh()->stock);
    }

    public function test_admin_pays_chosen_invoice_partly_then_fully(): void
    {
        $first = $this->creditPurchase('F-1', 0, now()->addDays(5)->toDateString());
        $second = $this->creditPurchase('F-2', 0, now()->addDays(20)->toDateString());

        $this->actingAs($this->admin)
            ->post("/purchases/{$second->id}/payments", ['amount' => '40.000', 'note' => 'Transfer BCA'])
            ->assertSessionHasNoErrors();

        $this->assertSame(100000, $first->fresh()->balance);
        $this->assertSame(60000, $second->fresh()->balance);
        $this->assertSame('Transfer BCA', $second->payments()->value('note'));

        $this->post("/purchases/{$second->id}/payments", ['amount' => '60.001'])->assertSessionHasErrors('amount');
        $this->post("/purchases/{$second->id}/payments", ['amount' => '60.000'])->assertSessionHasNoErrors();
        $this->assertSame(0, $second->fresh()->balance);

        $this->post("/purchases/{$second->id}/payments", ['amount' => '1'])->assertSessionHasErrors('amount');
    }

    public function test_payables_page_lists_suppliers_nearest_due_first_with_overdue(): void
    {
        $other = Supplier::factory()->create(['name' => 'CV Jauh']);
        $this->creditPurchase('F-1', 0, now()->subDays(3)->toDateString());
        $this->creditPurchase('F-2', 50000, now()->addDays(10)->toDateString());
        app(PurchaseService::class)->create([
            'supplier_id' => $other->id, 'invoice_number' => 'X-1', 'invoice_date' => now()->toDateString(), 'tax_mode' => 'none',
            'payment_type' => 'credit', 'paid_now' => 0, 'due_date' => now()->addDays(60)->toDateString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 5000]],
        ], $this->admin);

        $this->actingAs($this->admin)->get('/payables')
            ->assertOk()
            ->assertSeeInOrder(['PT Sumber Part', '1 lewat jatuh tempo', 'Rp 150.000', 'CV Jauh', 'Rp 5.000']);

        $this->get("/payables/{$this->supplier->id}")
            ->assertOk()
            ->assertSeeInOrder(['F-1', 'Lewat 3 hari', 'F-2']);

        $payables = app(PayableService::class);
        $this->assertSame(155000, $payables->total());
        $this->assertSame(1, $payables->overdueCount());

        $this->get('/dashboard')->assertSee('Rp 155.000')->assertSee('1 faktur lewat jatuh tempo');
    }

    public function test_cancelled_invoice_leaves_payables_and_keeps_payments(): void
    {
        $purchase = $this->creditPurchase('F-1', 30000, now()->addDays(10)->toDateString());
        app(PurchaseService::class)->cancel($purchase, $this->admin, 'Salah input');

        $this->assertSame(0, $purchase->fresh()->balance);
        $this->assertSame(0, app(PayableService::class)->total());
        $this->assertSame(1, $purchase->payments()->count());

        $this->actingAs($this->admin)->get("/purchases/{$purchase->id}")->assertOk()->assertSee('sudah dibayar');
        $this->post("/purchases/{$purchase->id}/payments", ['amount' => '1000'])->assertSessionHasErrors('amount');
    }

    public function test_input_vat_counts_on_invoice_date_whatever_is_paid(): void
    {
        app(PurchaseService::class)->create([
            'supplier_id' => $this->supplier->id, 'invoice_number' => 'P-1', 'invoice_date' => now()->toDateString(),
            'tax_mode' => 'exclusive', 'payment_type' => 'credit', 'paid_now' => 0, 'due_date' => now()->addMonth()->toDateString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => 10000]],
        ], $this->admin);

        $this->assertSame(11000, app(SalesReportService::class)->vat(now())->input);
    }

    public function test_purchase_pages_show_payment_state(): void
    {
        $purchase = $this->creditPurchase('F-7', 0, now()->subDay()->toDateString());

        $this->actingAs($this->admin)->get("/purchases/{$purchase->id}")->assertOk()->assertSee('Sisa utang')->assertSee('Catat pembayaran');
        $this->get('/purchases')->assertOk()->assertSee('Lewat jatuh tempo');
        $this->get('/purchases/create')->assertOk()->assertSee('Tempo')->assertSee('Jatuh tempo');
    }
}
