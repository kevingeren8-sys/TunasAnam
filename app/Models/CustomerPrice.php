<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerPrice extends Model
{
    protected $fillable = [
        'customer_id',
        'product_id',
        'unit_price',
        'het',
        'discount_bp',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'het' => 'integer',
            'discount_bp' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Still valid only while the product's HET has not changed since this price was saved. */
    public function isCurrentFor(Product $product): bool
    {
        return $this->het === $product->het;
    }
}
