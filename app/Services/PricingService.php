<?php

namespace App\Services;

use App\Enums\PriceSource;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Support\Percent;

/**
 * Works out the selling price of one product for a buyer. All discounts are basis points (3750 = 37,5%).
 * How a product is priced depends on its category.
 *
 * HET − discount categories (aftermarket, genuine, ban), highest priority first: admin's manual price > discount
 * picked by an admin at the till > customer's last price (only while the HET is unchanged; after a HET change the
 * last discount is applied to the new HET) > the customer's discount for the category > the general price
 * (HET, HET − general discount, or HET − a fixed Rupiah cut).
 *
 * Net categories (oli, aki): one price for everyone (the HET field) > the customer's last price while that net
 * price is unchanged (a deal an admin made) > admin's manual price. No discounts.
 *
 * "Bulatkan" rounds every non-manual price up to the next multiple of config('pos.rounding').
 */
class PricingService
{
    /** @return list<int> dropdown choices in basis points for this product and buyer (empty for net categories) */
    public function discountOptions(Product $product, ?Customer $customer): array
    {
        return $customer
            ? $product->category->customerDiscountOptions()
            : $product->category->generalDiscountOptions();
    }

    public function quote(
        Product $product,
        ?Customer $customer = null,
        ?CustomerPrice $lastPrice = null,
        ?int $chosenDiscountBp = null,
        ?int $manualPrice = null,
        bool $rounded = false,
    ): PriceQuote {
        $het = $product->het;

        if ($manualPrice !== null) {
            return new PriceQuote($het, $manualPrice, null, PriceSource::Manual);
        }

        $lastIsCurrent = $customer && $lastPrice?->isCurrentFor($product);
        $cut = null;

        if ($product->category->isNet()) {
            [$price, $discount, $source] = $lastIsCurrent
                ? [$lastPrice->unit_price, null, PriceSource::CustomerPrice]
                : [$het, null, PriceSource::General];
        } else {
            $customerDiscount = $customer?->discountFor($product->category);

            [$price, $discount, $source] = match (true) {
                $chosenDiscountBp !== null => [Percent::discount($het, $chosenDiscountBp), $chosenDiscountBp, PriceSource::ChosenDiscount],
                $lastIsCurrent => [$lastPrice->unit_price, $lastPrice->discount_bp, PriceSource::CustomerPrice],
                $customer && $lastPrice?->discount_bp !== null => [Percent::discount($het, $lastPrice->discount_bp), $lastPrice->discount_bp, PriceSource::CustomerPrice],
                $customerDiscount !== null => [Percent::discount($het, $customerDiscount), $customerDiscount, PriceSource::CustomerDiscount],
                default => [$product->generalPrice(), $product->general_price_cut === null ? $product->general_discount_bp : null, PriceSource::General],
            };

            if ($source === PriceSource::General) {
                $cut = $product->general_price_cut;
            }
        }

        if ($rounded) {
            $price = self::roundUp($price);
        }

        return new PriceQuote($het, $price, $discount, $source, $cut);
    }

    public static function roundUp(int $price): int
    {
        $step = (int) config('pos.rounding');

        return intdiv($price + $step - 1, $step) * $step;
    }
}
