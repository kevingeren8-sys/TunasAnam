<?php

namespace App\Models;

use App\Support\Percent;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'address',
        'notes',
    ];

    public function categoryDiscounts(): HasMany
    {
        return $this->hasMany(CustomerCategoryDiscount::class);
    }

    /** The customer's discount for a category, in basis points; null when none is set (general price applies). */
    public function discountFor(Category $category): ?int
    {
        if ($category->isNet()) {
            return null;
        }

        return $this->categoryDiscounts->firstWhere('category_id', $category->id)?->discount_bp;
    }

    /** Short text such as "Aftermarket 42% · Genuine 15%". */
    public function discountSummary(): string
    {
        return $this->categoryDiscounts
            ->sortBy(fn (CustomerCategoryDiscount $discount) => [$discount->category->position, $discount->category->name])
            ->map(fn (CustomerCategoryDiscount $discount) => $discount->category->name.' '.Percent::format($discount->discount_bp))
            ->implode(' · ') ?: 'Tanpa diskon khusus';
    }

    public function prices(): HasMany
    {
        return $this->hasMany(CustomerPrice::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
