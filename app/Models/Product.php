<?php

namespace App\Models;

use App\Support\Percent;
use App\Support\Rupiah;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /** Pricing always needs the category; the table is tiny. */
    protected $with = ['category'];

    protected $fillable = [
        'sku',
        'name',
        'het',
        'general_discount_bp',
        'general_price_cut',
        'min_stock',
        'category_id',
    ];

    protected function casts(): array
    {
        return [
            'sku' => 'string',
            'het' => 'integer',
            'general_discount_bp' => 'integer',
            'general_price_cut' => 'integer',
            'stock' => 'integer',
            'min_stock' => 'integer',
        ];
    }

    /**
     * Selling price for walk-in buyers. Net categories: the HET field is the net price. Otherwise the HET minus
     * a fixed Rupiah cut when one is set, else minus the general discount. Null until the HET is known.
     */
    public function generalPrice(): ?int
    {
        return match (true) {
            $this->het === null => null,
            $this->category->isNet() => $this->het,
            $this->general_price_cut !== null => max(0, $this->het - $this->general_price_cut),
            default => Percent::discount($this->het, $this->general_discount_bp),
        };
    }

    /** How the general price is made, for lists: "Nett", "Pricelist", "−25%" or "−Rp 10.000". */
    public function generalPriceRule(): string
    {
        return match (true) {
            $this->category->isNet() => 'Nett',
            $this->general_price_cut !== null => '−'.Rupiah::format($this->general_price_cut),
            $this->general_discount_bp === 0 => 'Pricelist',
            default => '−'.Percent::format($this->general_discount_bp),
        };
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Stock is at or below the minimum the admin set (only for watched products). */
    public function isLowOnStock(): bool
    {
        return $this->min_stock !== null && $this->stock <= $this->min_stock;
    }

    /** @param  Builder<Product>  $query */
    public function scopeLowOnStock(Builder $query): void
    {
        $query->whereNotNull('min_stock')->whereColumn('stock', '<=', 'min_stock');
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
