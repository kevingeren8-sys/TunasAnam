<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Revenue and profit figures for the admin dashboard. Voided sales are always excluded.
 *
 * Omzet = what customers paid (VAT-inclusive). Laba kotor = DPP of sales - FIFO cost (HPP),
 * both excluding VAT, because the shop is PKP and passes VAT through.
 */
class SalesReportService
{
    public function summary(CarbonInterface $from, CarbonInterface $to): object
    {
        $sales = $this->completedBetween($from, $to)
            ->selectRaw('COUNT(*) as transactions, COALESCE(SUM(total), 0) as omzet, COALESCE(SUM(dpp), 0) as dpp, COALESCE(SUM(tax_amount), 0) as tax')
            ->first();

        $hpp = (int) SaleItem::whereIn('sale_id', $this->completedBetween($from, $to)->select('id'))->sum('cost_total');

        $dpp = (int) $sales->dpp;
        $profit = $dpp - $hpp;

        return (object) [
            'transactions' => (int) $sales->transactions,
            'omzet' => (int) $sales->omzet,
            'dpp' => $dpp,
            'tax' => (int) $sales->tax,
            'hpp' => $hpp,
            'profit' => $profit,
            'margin' => $dpp > 0 ? round($profit / $dpp * 100, 1) : null,
        ];
    }

    /**
     * @return array<string, object> keyed by period name: today, week (Monday-today), month, year
     */
    public function periods(CarbonInterface $now): array
    {
        $now = CarbonImmutable::instance($now);

        return [
            'today' => $this->summary($now->startOfDay(), $now->endOfDay()),
            'week' => $this->summary($now->startOfWeek(CarbonInterface::MONDAY), $now->endOfDay()),
            'month' => $this->summary($now->startOfMonth(), $now->endOfDay()),
            'year' => $this->summary($now->startOfYear(), $now->endOfDay()),
        ];
    }

    /**
     * Omzet and profit per day for every day of the given month.
     *
     * @return Collection<int, object{date: CarbonImmutable, omzet: int, profit: int, transactions: int}>
     */
    public function daily(CarbonInterface $month): Collection
    {
        $from = CarbonImmutable::instance($month)->startOfMonth();
        $to = $from->endOfMonth();

        $sales = $this->completedBetween($from, $to)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as transactions, SUM(total) as omzet, SUM(dpp) as dpp')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()
            ->keyBy(fn ($row) => substr((string) $row->day, 0, 10));

        $costs = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', SaleStatus::Completed)
            ->whereBetween('sales.created_at', [$from, $to])
            ->selectRaw('DATE(sales.created_at) as day, SUM(sale_items.cost_total) as hpp')
            ->groupBy(DB::raw('DATE(sales.created_at)'))
            ->get()
            ->keyBy(fn ($row) => substr((string) $row->day, 0, 10));

        return collect(range(1, $from->daysInMonth))->map(function (int $day) use ($from, $sales, $costs) {
            $date = $from->setDay($day);
            $key = $date->toDateString();
            $row = $sales->get($key);

            return (object) [
                'date' => $date,
                'transactions' => (int) ($row->transactions ?? 0),
                'omzet' => (int) ($row->omzet ?? 0),
                'profit' => (int) ($row->dpp ?? 0) - (int) ($costs->get($key)->hpp ?? 0),
            ];
        });
    }

    /**
     * Output VAT (from sales) against input VAT (from supplier invoices) for one month.
     */
    public function vat(CarbonInterface $month): object
    {
        $from = CarbonImmutable::instance($month)->startOfMonth();
        $to = $from->endOfMonth();

        $output = (int) $this->completedBetween($from, $to)->sum('tax_amount');
        $input = (int) Purchase::whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])->sum('tax_amount');

        return (object) [
            'output' => $output,
            'input' => $input,
            'net' => $output - $input,
        ];
    }

    /** @return Builder<Sale> */
    private function completedBetween(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return Sale::query()
            ->where('status', SaleStatus::Completed)
            ->whereBetween('created_at', [$from, $to]);
    }
}
