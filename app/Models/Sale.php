<?php

namespace App\Models;

use App\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Sale extends Model
{
    protected $fillable = [
        'invoice_number',
        'user_id',
        'customer_id',
        'total',
        'rounded',
        'dpp',
        'tax_amount',
        'paid',
        'change',
        'balance',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'rounded' => 'boolean',
            'dpp' => 'integer',
            'tax_amount' => 'integer',
            'paid' => 'integer',
            'change' => 'integer',
            'balance' => 'integer',
            'status' => SaleStatus::class,
            'voided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Sold on credit (tempo): less than the total was paid at checkout. */
    public function wasOnCredit(): bool
    {
        return $this->paid < $this->total;
    }

    /** Everything received for this sale so far, at checkout and afterwards. */
    public function amountReceived(): int
    {
        return (int) $this->payments->sum('amount');
    }

    /** When the sale became fully paid (the last payment), or null while something is still owed or it is voided. */
    public function paidOffAt(): ?Carbon
    {
        if ($this->isVoided() || $this->balance > 0) {
            return null;
        }

        return $this->payments->max('paid_at') ?? $this->created_at;
    }

    /** A completed sale the customer has not fully paid yet (piutang). */
    public function isOutstanding(): bool
    {
        return ! $this->isVoided() && $this->balance > 0;
    }

    /** @param  Builder<Sale>  $query */
    #[Scope]
    protected function outstanding(Builder $query): void
    {
        $query->where('status', SaleStatus::Completed)->where('balance', '>', 0);
    }

    public function isVoided(): bool
    {
        return $this->status === SaleStatus::Voided;
    }
}
