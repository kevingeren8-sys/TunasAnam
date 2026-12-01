<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Utang supplier: what the shop still owes on Barang Masuk invoices bought on credit (purchases.balance),
 * paid invoice by invoice, because suppliers bill per invoice number and the owner picks what fits the budget.
 * PPN masukan is not touched here; it counts on the invoice date.
 */
class PayableService
{
    /**
     * Suppliers the shop owes money to, the nearest due date first (invoices without a due date last).
     *
     * @return Collection<int, object{supplier: Supplier, balance: int, invoices: int, next_due: ?CarbonImmutable, overdue: int}>
     */
    public function suppliers(): Collection
    {
        $today = CarbonImmutable::today()->toDateString();

        $rows = Purchase::outstanding()
            ->groupBy('supplier_id')
            ->selectRaw('supplier_id, SUM(balance) as balance, COUNT(*) as invoices, MIN(due_date) as next_due')
            ->selectRaw('SUM(CASE WHEN due_date < ? THEN 1 ELSE 0 END) as overdue', [$today])
            ->get();

        $suppliers = Supplier::whereIn('id', $rows->pluck('supplier_id'))->get()->keyBy('id');

        return $rows
            ->map(fn ($row) => (object) [
                'supplier' => $suppliers[$row->supplier_id],
                'balance' => (int) $row->balance,
                'invoices' => (int) $row->invoices,
                'next_due' => $row->next_due ? CarbonImmutable::parse($row->next_due) : null,
                'overdue' => (int) $row->overdue,
            ])
            ->sortBy(fn ($row) => $row->next_due?->timestamp ?? PHP_INT_MAX)
            ->values();
    }

    public function total(): int
    {
        return (int) Purchase::outstanding()->sum('balance');
    }

    public function overdueCount(): int
    {
        return Purchase::outstanding()->whereDate('due_date', '<', CarbonImmutable::today())->count();
    }

    /** @return Collection<int, Purchase> open invoices of one supplier, nearest due date first */
    public function openPurchases(Supplier $supplier): Collection
    {
        return $supplier->purchases()->outstanding()
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Records a payment on one invoice; part of the balance is fine.
     *
     * @throws ValidationException when the invoice is cancelled or already paid, or the amount is more than owed
     */
    public function pay(Purchase $purchase, int $amount, User $user, ?string $note = null): SupplierPayment
    {
        return DB::transaction(function () use ($purchase, $amount, $user, $note) {
            $locked = Purchase::whereKey($purchase->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isOutstanding()) {
                throw ValidationException::withMessages(['amount' => "Faktur {$locked->invoice_number} tidak punya sisa utang."]);
            }

            if ($amount > $locked->balance) {
                throw ValidationException::withMessages([
                    'amount' => "Pembayaran melebihi sisa utang faktur {$locked->invoice_number} (".Rupiah::format($locked->balance).').',
                ]);
            }

            $locked->forceFill(['balance' => $locked->balance - $amount])->save();

            return $locked->payments()->create([
                'user_id' => $user->id,
                'amount' => $amount,
                'paid_at' => now(),
                'note' => $note,
            ]);
        });
    }
}
