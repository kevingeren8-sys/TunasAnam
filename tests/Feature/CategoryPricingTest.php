<?php

namespace Tests\Feature;

use App\Enums\PriceSource;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PricingService;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\SalesReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryPricingTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    private Customer $bengkel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricing = app(PricingService::class);
        $this->bengkel = Customer::factory()->withDiscount(4200)->withDiscount(1500, 'Genuine')->create(['name' => 'Bengkel Jaya']);
        $this->bengkel->load('categoryDiscounts.category');
    }

    private function category(string $name): Category
    {
        return Category::where('name', $name)->firstOrFail();
    }

    public function test_categories_are_seeded_with_their_pricing_rules(): void
    {
        $this->assertSame(['Aftermarket', 'Genuine', 'Ban', 'Oli', 'Aki'], Category::ordered()->pluck('name')->all());
        $this->assertSame([4000, 4200, 4500], $this->category('Aftermarket')->customerDiscountOptions());
        $this->assertSame([1000, 1500, 1700], $this->category('Genuine')->customerDiscountOptions());
        $this->assertSame([2500, 3000], $this->category('Ban')->customerDiscountOptions());
        $this->assertTrue($this->category('Oli')->isNet());
        $this->assertSame([], $this->category('Aki')->customerDiscountOptions());
        $this->assertSame(100, $this->category('Aftermarket')->suggested_markup_pct);
    }

    public function test_customer_discount_follows_the_product_category(): void
    {
        $aftermarket = Product::factory()->create(['het' => 100000]);
        $genuine = Product::factory()->inCategory('Genuine')->create(['het' => 100000]);
        $ban = Product::factory()->inCategory('Ban')->create(['het' => 100000, 'general_discount_bp' => 1500]);

        $this->assertSame(58000, $this->pricing->quote($aftermarket, $this->bengkel)->unitPrice);
        $this->assertSame(85000, $this->pricing->quote($genuine, $this->bengkel)->unitPrice);

        // No Ban discount for this customer: the general price applies.
        $quote = $this->pricing->quote($ban, $this->bengkel);
        $this->assertSame(85000, $quote->unitPrice);
        $this->assertSame(PriceSource::General, $quote->source);
    }

    public function test_net_category_sells_at_one_price_for_everyone(): void
    {
        $oli = Product::factory()->inCategory('Oli')->create(['het' => 58000, 'general_discount_bp' => 2500]);

        foreach ([null, $this->bengkel] as $buyer) {
            $quote = $this->pricing->quote($oli, $buyer, chosenDiscountBp: 4500);
            $this->assertSame(58000, $quote->unitPrice);
            $this->assertNull($quote->discountBp);
        }

        $this->assertSame([], $this->pricing->discountOptions($oli, $this->bengkel));
        $this->assertSame('Nett', $oli->generalPriceRule());
    }

    public function test_admin_deal_on_net_price_is_remembered_until_the_net_price_changes(): void
    {
        $oli = Product::factory()->inCategory('Oli')->create(['het' => 58000]);
        $deal = new CustomerPrice(['unit_price' => 55000, 'het' => 58000, 'discount_bp' => null]);

        $this->assertSame(55000, $this->pricing->quote($oli, $this->bengkel, $deal)->unitPrice);

        $oli->het = 60000;
        $this->assertSame(60000, $this->pricing->quote($oli, $this->bengkel, $deal)->unitPrice);
    }

    public function test_general_price_with_rupiah_cut(): void
    {
        $product = Product::factory()->create(['het' => 150000, 'general_price_cut' => 10000]);

        $quote = $this->pricing->quote($product);
        $this->assertSame(140000, $quote->unitPrice);
        $this->assertSame(10000, $quote->cut);
        $this->assertNull($quote->discountBp);
    }

    public function test_new_product_sells_at_pricelist_until_admin_sets_a_general_price(): void
    {
        $products = app(ProductService::class);

        foreach (['Aftermarket', 'Genuine', 'Ban', 'Oli', 'Aki'] as $index => $name) {
            $product = $products->create(['sku' => "N-{$index}", 'name' => $name, 'category_id' => $this->category($name)->id]);
            $this->assertSame(0, $product->general_discount_bp);
            $this->assertNull($product->general_price_cut);
        }
    }

    public function test_barang_masuk_creates_new_product_in_chosen_category(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post('/purchases', [
            'supplier_id' => Supplier::factory()->create()->id,
            'invoice_number' => 'F-1',
            'invoice_date' => now()->toDateString(),
            'tax_mode' => 'inclusive',
            'items' => [['new' => '1', 'new_sku' => 'BAN-1', 'new_name' => 'Ban 80/90', 'new_category_id' => $this->category('Ban')->id,
                'quantity' => 2, 'het' => '300.000', 'supplier_discount' => '30']],
        ])->assertSessionHasNoErrors();

        $product = Product::where('sku', 'BAN-1')->firstOrFail();
        $this->assertSame('Ban', $product->category->name);
        $this->assertSame(300000, $product->generalPrice());

        $this->get('/purchases/create')->assertOk()->assertSee('data-markup="100"', false);
    }

    public function test_till_shows_previous_price_and_cost_only_to_admin(): void
    {
        $product = Product::factory()->withStock(10, 30000)->create(['name' => 'Kampas', 'het' => 100000]);
        CustomerPrice::create(['customer_id' => $this->bengkel->id, 'product_id' => $product->id, 'unit_price' => 55000, 'het' => 90000, 'discount_bp' => 4500]);

        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier)->patch('/pos/customer', ['customer_id' => $this->bengkel->id]);
        $this->post('/pos/cart', ['product_id' => $product->id]);

        // HET went up from 90.000 to 100.000: last discount 45% on the new HET = 55.000 -> same price.
        $this->get('/pos')->assertOk()
            ->assertSeeInOrder(['Sebelumnya', 'Rp 55.000'])
            ->assertDontSee('Modal')
            ->assertDontSee('Harga khusus')
            ->assertDontSee('Diskon 45%');

        CustomerPrice::query()->update(['unit_price' => 50000, 'het' => 100000]);
        $this->get('/pos')->assertSeeInOrder(['Sebelumnya', 'Rp 50.000']);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->patch('/pos/customer', ['customer_id' => $this->bengkel->id]);
        $this->post('/pos/cart', ['product_id' => $product->id]);
        $this->patch("/pos/cart/{$product->id}", ['quantity' => 1, 'price' => '52.000']);
        $this->get('/pos')->assertOk()
            ->assertSeeInOrder(['Sebelumnya', 'Rp 50.000', 'naik'])
            ->assertSeeInOrder(['Modal', 'Rp 30.000'])
            ->assertSee('Harga khusus');
    }

    public function test_admin_till_shows_invoice_purchase_price_and_plain_margin(): void
    {
        $product = Product::factory()->create(['name' => 'Evalube 2T', 'het' => 50000]);
        $admin = User::factory()->admin()->create();
        $purchases = app(PurchaseService::class);
        $invoice = fn (string $number, string $mode, int $price) => $purchases->create([
            'supplier_id' => Supplier::factory()->create()->id, 'invoice_number' => $number, 'invoice_date' => now()->toDateString(),
            'tax_mode' => $mode, 'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => $price]],
        ], $admin);
        $invoice('F-1', 'inclusive', 44020);
        $invoice('F-2', 'exclusive', 40000);
        $invoice('F-3', 'none', 41000);

        $this->actingAs($admin)->post('/pos/cart', ['product_id' => $product->id]);
        $this->get('/pos')->assertOk()
            ->assertSeeInOrder(['Modal', 'Rp 44.020', '/unit', 'selisih', 'Rp 5.980'])
            ->assertDontSee('tanpa PPN')
            ->assertDontSee('DPP');

        // FIFO: 44.020 (invoice incl. PPN) + 44.400 (40.000 + PPN) + 41.000 (no PPN) = 129.420 for 3 units -> 43.140 each.
        $this->patch("/pos/cart/{$product->id}", ['quantity' => 3]);
        $this->get('/pos')->assertSeeInOrder(['Modal', 'Rp 43.140', 'selisih', 'Rp 6.860']);
    }

    public function test_admin_deal_becomes_the_cashier_price_next_time(): void
    {
        $oli = Product::factory()->inCategory('Oli')->withStock(100, 40000)->create(['het' => 58000]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch('/pos/customer', ['customer_id' => $this->bengkel->id]);
        $this->post('/pos/cart', ['product_id' => $oli->id, 'quantity' => 24]);
        $this->patch("/pos/cart/{$oli->id}", ['quantity' => 24, 'price' => '55.000']);
        $this->post('/pos/checkout', ['paid' => 2000000])->assertSessionHasNoErrors();

        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier)->patch('/pos/customer', ['customer_id' => $this->bengkel->id]);
        $this->post('/pos/cart', ['product_id' => $oli->id, 'quantity' => 2]);
        $this->post('/pos/checkout', ['paid' => 200000])->assertSessionHasNoErrors();

        $this->assertSame(55000, Sale::latest('id')->firstOrFail()->items()->firstOrFail()->unit_price);
    }

    public function test_till_filters_products_by_category(): void
    {
        Product::factory()->inCategory('Oli')->create(['name' => 'Oli Mesin', 'het' => 50000]);
        Product::factory()->create(['name' => 'Kampas Rem', 'het' => 50000]);

        $this->actingAs(User::factory()->cashier()->create())
            ->get('/pos?category_id='.$this->category('Oli')->id)
            ->assertOk()->assertSee('Oli Mesin')->assertDontSee('Kampas Rem');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/products?category_id='.$this->category('Oli')->id)
            ->assertOk()->assertSee('Oli Mesin')->assertDontSee('Kampas Rem');
    }

    public function test_dashboard_splits_month_by_category_and_adds_up(): void
    {
        $admin = User::factory()->admin()->create();
        $kampas = Product::factory()->withStock(10, 20000)->create(['het' => 50000]);
        $oli = Product::factory()->inCategory('Oli')->withStock(10, 40000)->create(['het' => 58333]);
        app(SaleService::class)->checkout($admin, ['items' => [$kampas->id => ['quantity' => 3], $oli->id => ['quantity' => 1]]], 1000000);
        app(SaleService::class)->checkout($admin, ['items' => [$oli->id => ['quantity' => 2]]], 1000000);

        $reports = app(SalesReportService::class);
        $groups = $reports->byCategory(now()->startOfMonth(), now()->endOfMonth());
        $summary = $reports->summary(now()->startOfMonth(), now()->endOfMonth());

        $this->assertSame(['Aftermarket', 'Oli'], $groups->pluck('label')->all());
        $this->assertSame($summary->omzet, $groups->sum('omzet'));
        $this->assertSame($summary->modal, $groups->sum('modal'));
        $this->assertSame($summary->untung, $groups->sum('untung'));
        // Opening stock without an invoice counts at its recorded cost: 3 x 20.000 and 3 x 40.000.
        $this->assertSame([60000, 120000], $groups->pluck('modal')->all());

        $this->actingAs($admin)->get('/dashboard')->assertSeeInOrder(['Omzet per kategori', 'Aftermarket', 'Oli']);
    }

    public function test_admin_manages_categories(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/categories', [
            'name' => 'Busi', 'pricing' => 'het_discount', 'customer_discounts' => '20 / 22,5 /25',
        ])->assertRedirect('/categories');

        $busi = $this->category('Busi');
        $this->assertSame([2000, 2250, 2500], $busi->customerDiscountOptions());
        $this->assertSame(6, $busi->position);

        $this->put("/categories/{$busi->id}", ['name' => 'Busi', 'pricing' => 'net', 'customer_discounts' => '20'])
            ->assertRedirect();
        $busi->refresh();
        $this->assertTrue($busi->isNet());
        $this->assertSame([], $busi->customerDiscountOptions());

        $this->post('/categories', ['name' => 'X', 'pricing' => 'het_discount', 'customer_discounts' => '40 / abc'])->assertSessionHasErrors('customer_discounts');
        $this->post('/categories', ['name' => 'Oli', 'pricing' => 'net'])->assertSessionHasErrors('name');

        $this->get('/categories')->assertOk()->assertSeeInOrder(['Aftermarket', '40% / 42% / 45%', 'Busi']);
    }
}
