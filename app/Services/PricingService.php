<?php

namespace App\Services;

use App\Enums\PriceSource;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Support\Percent;

/**
 * Works out the selling price of one product for a buyer. All discounts are basis points (3750 = 37,5%).
 *
 * Priority: admin's manual price > discount picked or typed at the till > customer's last price
 * (only while HET is unchanged; after a HET change the last discount is applied to the new HET)
 * > customer's default discount > the product's general discount. "Bulatkan" rounds every
 * non-manual price up to the next multiple of config('pos.rounding').
 */
class PricingService
{
    /** @return list<int> dropdown choices in basis points */
    public function discountOptions(?Customer $customer): array
    {
        return config($customer ? 'pos.discounts.customer' : 'pos.discounts.general');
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

        [$price, $discount, $source] = match (true) {
            $chosenDiscountBp !== null => [Percent::discount($het, $chosenDiscountBp), $chosenDiscountBp, PriceSource::ChosenDiscount],
            $customer && $lastPrice?->isCurrentFor($product) => [$lastPrice->unit_price, $lastPrice->discount_bp, PriceSource::CustomerPrice],
            $customer && $lastPrice?->discount_bp !== null => [Percent::discount($het, $lastPrice->discount_bp), $lastPrice->discount_bp, PriceSource::CustomerPrice],
            $customer !== null => [Percent::discount($het, $customer->default_discount_bp), $customer->default_discount_bp, PriceSource::CustomerDiscount],
            default => [Percent::discount($het, $product->general_discount_bp), $product->general_discount_bp, PriceSource::General],
        };

        if ($rounded) {
            $price = self::roundUp($price);
        }

        return new PriceQuote($het, $price, $discount, $source);
    }

    public static function roundUp(int $price): int
    {
        $step = (int) config('pos.rounding');

        return intdiv($price + $step - 1, $step) * $step;
    }
}
