<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "Analisis barang": which products sell fast, and which sit on the shelf tying up capital.
 * Read-only; voided sales are excluded. Untung = omzet − modal as on the supplier invoices, like the dashboard.
 */
class ProductAnalysisService
{
    public function __construct(private SalesReportService $reports) {}

    /** Period choices in days for the fast movers, and the "no sale for" choices for dead stock. */
    public const PERIODS = [30, 90];

    public const DEAD_AFTER = [60, 90, 180];

    /**
     * Products sold in the last $days days, most units first.
     *
     * @return Collection<int, object{product: Product, quantity: int, omzet: int, modal: int, untung: int, margin: ?float, stock: int}>
     */
    public function fastMovers(int $days, int $limit = 20): Collection
    {
        $from = CarbonImmutable::now()->subDays($days)->startOfDay();

        $totals = DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->leftJoinSub($this->reports->itemModal(), 'im', 'im.sale_item_id', '=', 'si.id')
            ->where('s.status', SaleStatus::Completed->value)
            ->where('s.created_at', '>=', $from)
            ->groupBy('si.product_id')
            ->selectRaw('si.product_id, SUM(si.quantity) as quantity, SUM(si.subtotal) as omzet, SUM(COALESCE(im.modal, si.cost_total)) as modal')
            ->get()
            ->map(function ($row) {
                $omzet = (int) $row->omzet;
                $modal = (int) $row->modal;

                return (object) [
                    'product_id' => (int) $row->product_id,
                    'quantity' => (int) $row->quantity,
                    'omzet' => $omzet,
                    'modal' => $modal,
                    'untung' => $omzet - $modal,
                    'margin' => $omzet > 0 ? round(($omzet - $modal) / $omzet * 100, 1) : null,
                ];
            })
            ->sortBy([['quantity', 'desc'], ['omzet', 'desc']])
            ->take($limit)
            ->values();

        $products = Product::whereIn('id', $totals->pluck('product_id'))->get()->keyBy('id');

        return $totals->map(function ($row) use ($products) {
            $row->product = $products[$row->product_id];
            $row->stock = $row->product->stock;

            return $row;
        });
    }

    /**
     * Products with stock that sold nothing in the last $days days, the most capital tied up first.
     * Stock that arrived within those days is not counted yet: it has not had the chance to sell.
     *
     * @return Collection<int, object{product: Product, stock: int, capital: int, last_sold_at: ?CarbonImmutable, received_at: CarbonImmutable}>
     */
    public function deadStock(int $days): Collection
    {
        $since = CarbonImmutable::now()->subDays($days)->startOfDay();

        $lastSold = DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->where('s.status', SaleStatus::Completed->value)
            ->groupBy('si.product_id')
            ->selectRaw('si.product_id, MAX(s.created_at) as last_sold_at');

        $rows = DB::table('stock_batches as b')
            ->join('products as p', 'p.id', '=', 'b.product_id')
            ->leftJoinSub($lastSold, 'ls', 'ls.product_id', '=', 'b.product_id')
            ->where('b.remaining', '>', 0)
            ->where(fn ($query) => $query->whereNull('ls.last_sold_at')->orWhere('ls.last_sold_at', '<', $since))
            ->groupBy('b.product_id', 'ls.last_sold_at')
            ->havingRaw('MIN(b.received_at) < ?', [$since])
            ->selectRaw('b.product_id, ls.last_sold_at, MIN(b.received_at) as received_at, SUM(b.remaining) as stock, SUM(b.remaining * b.unit_cost) as capital')
            ->get();

        $products = Product::whereIn('id', $rows->pluck('product_id'))->get()->keyBy('id');

        return $rows
            ->map(fn ($row) => (object) [
                'product' => $products[$row->product_id],
                'stock' => (int) $row->stock,
                'capital' => (int) $row->capital,
                'last_sold_at' => $row->last_sold_at ? CarbonImmutable::parse($row->last_sold_at) : null,
                'received_at' => CarbonImmutable::parse($row->received_at),
            ])
            ->sortByDesc('capital')
            ->values();
    }

    public function deadStockCapital(int $days): int
    {
        return (int) $this->deadStock($days)->sum('capital');
    }
}
