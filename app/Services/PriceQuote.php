<?php

namespace App\Services;

use App\Enums\PriceSource;

final readonly class PriceQuote
{
    /**
     * @param  ?int  $discountBp  discount from the HET in basis points, null for net or manual prices
     * @param  ?int  $cut  fixed Rupiah cut from the HET (general price only)
     */
    public function __construct(
        public int $het,
        public int $unitPrice,
        public ?int $discountBp,
        public PriceSource $source,
        public ?int $cut = null,
    ) {}
}
