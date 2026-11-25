<?php

namespace App\Models;

use App\Enums\PriceSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    protected $fillable = [
        'product_id',
        'product_sku',
        'product_name',
        'het',
        'discount_bp',
        'price_source',
        'unit_price',
        'quantity',
        'subtotal',
        'cost_total',
    ];

    protected function casts(): array
    {
        return [
            'het' => 'integer',
            'discount_bp' => 'integer',
            'price_source' => PriceSource::class,
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'subtotal' => 'integer',
            'cost_total' => 'integer',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(SaleItemBatch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
