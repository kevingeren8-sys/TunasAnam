<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Services\ReceivableService;
use App\Services\SaleService;
use App\Support\Terbilang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    private Customer $bengkel;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashier = User::factory()->cashier()->create();
        $this->bengkel = Customer::factory()->create(['name' => 'Bengkel Cengkareng', 'phone' => '0811', 'address' => 'Jl. Daan Mogot 10, Jakarta']);
        $this->product = Product::factory()->withStock(100)->create(['sku' => 'MTL-510', 'name' => 'Motul 2T 510 1L', 'het' => 151000]);
    }

    public function test_amounts_in_words(): void
    {
        $this->assertSame('Nol rupiah', Terbilang::rupiah(0));
        $this->assertSame('Sebelas ribu rupiah', Terbilang::rupiah(11000));
        $this->assertSame('Seratus sebelas rupiah', Terbilang::rupiah(111));
        $this->assertSame('Seribu lima ratus rupiah', Terbilang::rupiah(1500));
        $this->assertSame('Lima juta tiga ratus sembilan puluh empat ribu rupiah', Terbilang::rupiah(5394000));
        $this->assertSame('Dua miliar rupiah', Terbilang::rupiah(2000000000));
    }

    public function test_cash_sale_invoice_is_paid_and_hides_tax(): void
    {
        $sale = app(SaleService::class)->checkout($this->cashier, ['items' => [$this->product->id => ['quantity' => 12]]], 2000000);

        $this->actingAs($this->cashier)->get("/sales/{$sale->id}/invoice")
            ->assertOk()
            ->assertSee('size: 9.5in 11in', false)
            ->assertSeeInOrder(['INVOICE', 'Umum', $sale->invoice_number, 'MTL-510', 'Motul 2T 510 1L', '12', '151.000', '1.812.000'])
            ->assertSee('Satu juta delapan ratus dua belas ribu rupiah')
            ->assertSee('LUNAS '.$sale->created_at->format('d/m/Y'))
            ->assertDontSee('BELUM LUNAS')
            ->assertDontSee('PPN')
            ->assertDontSee('DPP');
    }

    public function test_credit_sale_invoice_is_unpaid_until_the_payment_comes_in(): void
    {
        $sale = app(SaleService::class)->checkout($this->cashier, [
            'customer_id' => $this->bengkel->id, 'items' => [$this->product->id => ['quantity' => 2]],
        ], 0, credit: true);

        $this->actingAs($this->cashier)->get("/sales/{$sale->id}/invoice")
            ->assertSeeInOrder(['Bengkel Cengkareng', 'Alamat', 'Jl. Daan Mogot 10, Jakarta', 'Telepon', '0811'])
            ->assertSeeInOrder(['Sudah dibayar', 'Rp 0', 'Sisa tagihan', 'Rp 302.000', 'BELUM LUNAS']);

        $this->travel(2)->days();
        app(ReceivableService::class)->receive($this->bengkel, 302000, $this->cashier);

        $this->get("/sales/{$sale->id}/invoice")
            ->assertSeeInOrder(['Sudah dibayar', 'Rp 302.000', 'LUNAS '.now()->format('d/m/Y')])
            ->assertDontSee('BELUM LUNAS')
            ->assertDontSee('Sisa tagihan');
    }

    public function test_voided_sale_invoice_says_cancelled_never_paid(): void
    {
        $sale = app(SaleService::class)->checkout($this->cashier, ['items' => [$this->product->id => ['quantity' => 1]]], 151000);
        app(SaleService::class)->void($sale, User::factory()->admin()->create());

        $this->actingAs($this->cashier)->get("/sales/{$sale->id}/invoice")
            ->assertSee('DIBATALKAN')
            ->assertDontSee('LUNAS');
    }

    public function test_invoice_access_follows_receipt_access(): void
    {
        $sale = app(SaleService::class)->checkout($this->cashier, ['items' => [$this->product->id => ['quantity' => 1]]], 151000);

        $this->actingAs(User::factory()->admin()->create())->get("/sales/{$sale->id}/invoice")->assertOk();
        $this->actingAs(User::factory()->cashier()->create())->get("/sales/{$sale->id}/invoice")->assertForbidden();
        $this->actingAs($this->cashier)->get("/sales/{$sale->id}")->assertSee(route('sales.invoice', $sale), false);
    }
}
