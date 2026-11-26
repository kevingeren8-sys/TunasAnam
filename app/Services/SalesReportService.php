<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Enums\TaxMode;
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
    /** Where sold goods came from, by the PPN mode of their Barang Masuk invoice. */
    public const SOURCES = [
        'ppn' => 'Faktur dengan PPN (supplier PKP)',
        'non_ppn' => 'Faktur tanpa PPN (supplier non-PKP)',
        'other' => 'Lainnya (stok awal / penyesuaian)',
    ];

    /**
     * Omzet, DPP, PPN keluaran, HPP and profit split by where the sold units came from, using the FIFO
     * batches each sale item took (sale_item_batches -> stock batch -> purchase invoice tax mode).
     * A sale item drawn from batches of different sources is split by units. Amounts are allocated so
     * the groups add up exactly to summary(). This is an analysis view only: every sale still carries
     * PPN keluaran, whatever the source.
     *
     * @return Collection<string, object{label: string, omzet: int, dpp: int, tax: int, hpp: int, profit: int, margin: ?float}>
     */
    public function bySource(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $rows = DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->leftJoin('sale_item_batches as sib', 'sib.sale_item_id', '=', 'si.id')
            ->leftJoin('stock_batches as b', 'b.id', '=', 'sib.stock_batch_id')
            ->leftJoin('purchase_items as pi', 'pi.id', '=', 'b.purchase_item_id')
            ->leftJoin('purchases as p', 'p.id', '=', 'pi.purchase_id')
            ->where('s.status', SaleStatus::Completed->value)
            ->whereBetween('s.created_at', [$from, $to])
            ->orderBy('s.id')->orderBy('si.id')->orderBy('sib.id')
            ->get(['s.id as sale_id', 's.total as sale_total', 's.dpp as sale_dpp', 'si.id as item_id', 'si.subtotal',
                'si.quantity as item_quantity', 'si.cost_total', 'sib.quantity as batch_quantity', 'sib.unit_cost', 'p.tax_mode']);

        $totals = collect(self::SOURCES)->map(fn (string $label) => ['label' => $label, 'omzet' => 0, 'dpp' => 0, 'hpp' => 0]);

        foreach ($rows->groupBy('sale_id') as $saleRows) {
            $sale = $saleRows->first();
            $parts = [];

            foreach ($saleRows->groupBy('item_id') as $itemRows) {
                $item = $itemRows->first();
                $left = (int) $item->subtotal;

                foreach ($itemRows->values() as $index => $row) {
                    $isLast = $index === $itemRows->count() - 1;
                    $units = $row->batch_quantity === null ? (int) $item->item_quantity : (int) $row->batch_quantity;
                    $omzet = $isLast ? $left : self::share((int) $item->subtotal, $units, (int) $item->item_quantity);
                    $left -= $omzet;

                    $parts[] = [
                        'source' => self::source($row->tax_mode),
                        'omzet' => $omzet,
                        'hpp' => $row->batch_quantity === null ? (int) $item->cost_total : $units * (int) $row->unit_cost,
                    ];
                }
            }

            // The sale's DPP is split over its parts by omzet; the last part takes the rounding remainder.
            $dppLeft = (int) $sale->sale_dpp;
            foreach ($parts as $index => $part) {
                $dpp = $index === count($parts) - 1 ? $dppLeft : self::share((int) $sale->sale_dpp, $part['omzet'], (int) $sale->sale_total);
                $dppLeft -= $dpp;

                $group = $totals[$part['source']];
                $group['omzet'] += $part['omzet'];
                $group['dpp'] += $dpp;
                $group['hpp'] += $part['hpp'];
                $totals[$part['source']] = $group;
            }
        }

        return $totals->map(function (array $group) {
            $profit = $group['dpp'] - $group['hpp'];

            return (object) [
                ...$group,
                'tax' => $group['omzet'] - $group['dpp'],
                'profit' => $profit,
                'margin' => $group['dpp'] > 0 ? round($profit / $group['dpp'] * 100, 1) : null,
            ];
        });
    }

    private static function source(?string $taxMode): string
    {
        return match ($taxMode) {
            TaxMode::Exclusive->value, TaxMode::Inclusive->value => 'ppn',
            TaxMode::None->value => 'non_ppn',
            default => 'other',
        };
    }

    /** amount x part / whole, rounded half up (whole Rupiah). */
    private static function share(int $amount, int $part, int $whole): int
    {
        return $whole === 0 ? 0 : intdiv(2 * $amount * $part + $whole, 2 * $whole);
    }

    private function completedBetween(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return Sale::query()
            ->where('status', SaleStatus::Completed)
            ->whereBetween('created_at', [$from, $to]);
    }
}
