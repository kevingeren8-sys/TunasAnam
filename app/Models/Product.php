<?php

namespace App\Models;

use App\Support\Percent;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'sku',
        'name',
        'het',
        'general_discount_bp',
    ];

    protected function casts(): array
    {
        return [
            'sku' => 'string',
            'het' => 'integer',
            'general_discount_bp' => 'integer',
            'stock' => 'integer',
        ];
    }

    /** Selling price for walk-in buyers: HET minus the product's general discount. Null until the HET is known. */
    public function generalPrice(): ?int
    {
        return $this->het === null ? null : Percent::discount($this->het, $this->general_discount_bp);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function stockBatches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.mb_strtolower($term).'%';

        return $query->where(fn (Builder $q) => $q
            ->whereRaw('LOWER(name) LIKE ?', [$like])
            ->orWhereRaw('LOWER(sku) LIKE ?', [$like]));
    }
}
