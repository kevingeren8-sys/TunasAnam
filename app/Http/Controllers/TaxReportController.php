<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxReportController extends Controller
{
    /**
     * Input VAT (PPN masukan) per month for one year, plus the invoices of the selected month.
     */
    public function inputVat(Request $request): View
    {
        $year = $request->integer('year') ?: now()->year;
        $month = $request->integer('month') ?: null;

        $purchases = Purchase::query()
            ->with('supplier')
            ->active()
            ->whereYear('invoice_date', $year)
            ->where('tax_amount', '>', 0)
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get(['id', 'supplier_id', 'invoice_number', 'invoice_date', 'tax_invoice_number', 'subtotal', 'tax_amount', 'total']);

        $months = collect(range(1, 12))->map(function (int $m) use ($purchases) {
            $rows = $purchases->filter(fn (Purchase $p) => $p->invoice_date->month === $m);

            return (object) [
                'month' => $m,
                'count' => $rows->count(),
                'subtotal' => $rows->sum('subtotal'),
                'tax_amount' => $rows->sum('tax_amount'),
            ];
        });

        return view('reports.input-vat', [
            'year' => $year,
            'month' => $month,
            'months' => $months,
            'details' => $month ? $purchases->filter(fn (Purchase $p) => $p->invoice_date->month === $month) : collect(),
            'years' => range(now()->year, now()->year - 4),
        ]);
    }
}
