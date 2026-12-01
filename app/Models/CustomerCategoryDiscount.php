<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCategoryDiscount extends Model
{
    protected $fillable = [
        'customer_id',
        'category_id',
        'discount_bp',
    ];

    protected function casts(): array
    {
        return ['discount_bp' => 'integer'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
