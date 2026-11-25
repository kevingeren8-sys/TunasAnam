<?php

namespace Tests\Feature;

use App\Enums\PriceSource;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    private Product $product;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricing = app(PricingService::class);
        $this->product = Product::factory()->create(['het' => 76000, 'general_discount_bp' => 2500]);
        $this->customer = Customer::factory()->create(['default_discount_bp' => 4000]);
    }

    private function lastPrice(int $unitPrice, int $het, ?int $discount): CustomerPrice
    {
        return new CustomerPrice(['unit_price' => $unitPrice, 'het' => $het, 'discount_bp' => $discount]);
    }

    public function test_general_buyer_gets_het_minus_general_discount(): void
    {
        $quote = $this->pricing->quote($this->product);

        $this->assertSame(57000, $quote->unitPrice);
        $this->assertSame(2500, $quote->discountBp);
        $this->assertSame(PriceSource::General, $quote->source);
    }

    public function test_customer_without_history_gets_default_discount(): void
    {
        $quote = $this->pricing->quote($this->product, $this->customer);

        $this->assertSame(45600, $quote->unitPrice);
        $this->assertSame(PriceSource::CustomerDiscount, $quote->source);
    }

    public function test_discount_picked_at_till_wins_over_defaults(): void
    {
        $quote = $this->pricing->quote($this->product, $this->customer, chosenDiscountBp: 4500);

        $this->assertSame(41800, $quote->unitPrice);
        $this->assertSame(PriceSource::ChosenDiscount, $quote->source);
    }

    public function test_last_price_is_reused_while_het_is_unchanged(): void
    {
        $quote = $this->pricing->quote($this->product, $this->customer, $this->lastPrice(43000, 76000, null));

        $this->assertSame(43000, $quote->unitPrice);
        $this->assertSame(PriceSource::CustomerPrice, $quote->source);
    }

    public function test_after_het_increase_last_discount_is_applied_to_new_het(): void
    {
        $this->product->het = 80000;

        $quote = $this->pricing->quote($this->product, $this->customer, $this->lastPrice(41800, 76000, 4500));

        $this->assertSame(44000, $quote->unitPrice);
        $this->assertSame(4500, $quote->discountBp);
    }

    public function test_after_het_increase_manual_last_price_falls_back_to_default_discount(): void
    {
        $this->product->het = 80000;

        $quote = $this->pricing->quote($this->product, $this->customer, $this->lastPrice(43000, 76000, null));

        $this->assertSame(48000, $quote->unitPrice);
        $this->assertSame(PriceSource::CustomerDiscount, $quote->source);
    }

    public function test_manual_price_wins_and_is_never_rounded(): void
    {
        $quote = $this->pricing->quote($this->product, $this->customer, chosenDiscountBp: 4500, manualPrice: 42250, rounded: true);

        $this->assertSame(42250, $quote->unitPrice);
        $this->assertNull($quote->discountBp);
        $this->assertSame(PriceSource::Manual, $quote->source);
    }

    public function test_rounding_always_goes_up_to_next_thousand(): void
    {
        $product = Product::factory()->create(['het' => 37500, 'general_discount_bp' => 0]);

        $this->assertSame(20625, $this->pricing->quote($product, $this->customer, chosenDiscountBp: 4500)->unitPrice);
        $this->assertSame(21000, $this->pricing->quote($product, $this->customer, chosenDiscountBp: 4500, rounded: true)->unitPrice);

        $this->assertSame(21000, PricingService::roundUp(20001));
        $this->assertSame(20000, PricingService::roundUp(20000));
    }
}
