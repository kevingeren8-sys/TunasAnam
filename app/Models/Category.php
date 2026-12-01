<?php

namespace App\Models;

use App\Enums\CategoryPricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name',
        'pricing',
        'customer_discounts',
        'suggested_markup_pct',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'pricing' => CategoryPricing::class,
            'customer_discounts' => 'array',
            'suggested_markup_pct' => 'integer',
            'position' => 'integer',
        ];
    }

    /** One selling price for everyone: no automatic discounts. */
    public function isNet(): bool
    {
        return $this->pricing === CategoryPricing::Net;
    }

    /** @return list<int> discount choices for customers, in basis points */
    public function customerDiscountOptions(): array
    {
        return $this->isNet() ? [] : array_map('intval', $this->customer_discounts ?? []);
    }

    /** @return list<int> discount choices for walk-in buyers, in basis points */
    public function generalDiscountOptions(): array
    {
        if ($this->isNet()) {
            return [];
        }

        return config('pos.discounts.general');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return Builder<Category> */
    public static function ordered()
    {
        return static::query()->orderBy('position')->orderBy('name');
    }
}
