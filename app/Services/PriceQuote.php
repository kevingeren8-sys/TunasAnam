<?php

namespace App\Services;

use App\Enums\PriceSource;

final readonly class PriceQuote
{
    public function __construct(
        public int $het,
        public int $unitPrice,
        public ?int $discountBp,
        public PriceSource $source,
    ) {}
}
