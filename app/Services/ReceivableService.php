<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Piutang: what customers still owe on completed sales (sales.balance) and the payments received later.
 * Omzet and PPN are not touched here; they count on the sale date.
 */
class ReceivableService
{
    /**
     * Customers with an open balance, longest waiting first.
     *
     * @return Collection<int, object{customer: Customer, balance: int, invoices: int, oldest_at: CarbonImmutable, age_days: int}>
     */
    public function customers(): Collection
    {
        $rows = Sale::outstanding()
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->selectRaw('customer_id, SUM(balance) as balance, COUNT(*) as invoices, MIN(created_at) as oldest_at')
            ->get();

        $customers = Customer::whereIn('id', $rows->pluck('customer_id'))->get()->keyBy('id');

        return $rows
            ->map(fn ($row) => (object) [
                'customer' => $customers[$row->customer_id],
                'balance' => (int) $row->balance,
                'invoices' => (int) $row->invoices,
                'oldest_at' => CarbonImmutable::parse($row->oldest_at),
                'age_days' => self::ageInDays(CarbonImmutable::parse($row->oldest_at)),
            ])
            ->sortBy('oldest_at')
            ->values();
    }

    public function total(): int
    {
        return (int) Sale::outstanding()->sum('balance');
    }

    /** @return Collection<int, Sale> open sales of one customer, oldest first */
    public function openSales(Customer $customer): Collection
    {
        return $customer->sales()->outstanding()->with('user')->orderBy('created_at')->orderBy('id')->get();
    }

    /**
     * Records money received from a customer. It pays off the oldest open sales first;
     * each sale touched gets its own payments row.
     *
     * @return Collection<int, Payment>
     *
     * @throws ValidationException when the amount is more than the customer owes
     */
    public function receive(Customer $customer, int $amount, User $user, ?string $note = null): Collection
    {
        return DB::transaction(function () use ($customer, $amount, $user, $note) {
            $sales = $customer->sales()->outstanding()->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
            $owed = (int) $sales->sum('balance');

            if ($amount > $owed) {
                throw ValidationException::withMessages([
                    'amount' => 'Pembayaran melebihi sisa tagihan '.Rupiah::format($owed).'.',
                ]);
            }

            $payments = collect();
            $left = $amount;

            foreach ($sales as $sale) {
                if ($left === 0) {
                    break;
                }

                $part = min($left, $sale->balance);
                $sale->forceFill(['balance' => $sale->balance - $part])->save();
                $payments->push($sale->payments()->create([
                    'user_id' => $user->id,
                    'amount' => $part,
                    'paid_at' => now(),
                    'note' => $note,
                ]));
                $left -= $part;
            }

            return $payments;
        });
    }

    public static function ageInDays(CarbonImmutable|\DateTimeInterface $date): int
    {
        return (int) CarbonImmutable::instance($date)->startOfDay()->diffInDays(CarbonImmutable::today());
    }
}
