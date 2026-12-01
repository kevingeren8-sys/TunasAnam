<?php

namespace App\Models;

use App\Enums\TaxMode;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $fillable = [
        'supplier_id',
        'user_id',
        'invoice_number',
        'invoice_date',
        'tax_invoice_number',
        'tax_mode',
        'subtotal',
        'tax_amount',
        'total',
        'notes',
        'due_date',
        'balance',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'tax_mode' => TaxMode::class,
            'subtotal' => 'integer',
            'tax_amount' => 'integer',
            'total' => 'integer',
            'cancelled_at' => 'datetime',
            'due_date' => 'date',
            'balance' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /** Still (partly) unpaid to the supplier, and not cancelled. */
    public function isOutstanding(): bool
    {
        return ! $this->isCancelled() && $this->balance > 0;
    }

    public function isOverdue(): bool
    {
        return $this->isOutstanding() && $this->due_date !== null && $this->due_date->isBefore(today());
    }

    /** @param  Builder<Purchase>  $query */
    #[Scope]
    protected function outstanding(Builder $query): void
    {
        $query->whereNull('cancelled_at')->where('balance', '>', 0);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** @param  Builder<Purchase>  $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }
}
