<?php

namespace App\Models;

use App\Enums\StockBatchSource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBatch extends Model
{
    protected $fillable = [
        'product_id',
        'purchase_item_id',
        'source',
        'unit_cost',
        'quantity',
        'remaining',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'source' => StockBatchSource::class,
            'unit_cost' => 'integer',
            'quantity' => 'integer',
            'remaining' => 'integer',
            'received_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    /**
     * Batches that still count for costing: a batch from a cancelled Barang Masuk is left out.
     *
     * @param  Builder<StockBatch>  $query
     */
    #[Scope]
    protected function valid(Builder $query): void
    {
        $query->whereDoesntHave('purchaseItem.purchase', fn (Builder $purchase) => $purchase->whereNotNull('cancelled_at'));
    }
}
