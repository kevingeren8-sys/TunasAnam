<?php

namespace App\Enums;

/**
 * How products of a category are priced. HET − discount: the HET (supplier pricelist, or the shop's own pricelist
 * for aftermarket parts) minus the buyer's discount. Net: one selling price for everyone (oli, aki), kept in the
 * product's HET field; no automatic discounts, only an admin's price for a special deal.
 */
enum CategoryPricing: string
{
    case HetDiscount = 'het_discount';
    case Net = 'net';

    public function label(): string
    {
        return match ($this) {
            self::HetDiscount => 'HET − diskon',
            self::Net => 'Harga nett',
        };
    }
}
