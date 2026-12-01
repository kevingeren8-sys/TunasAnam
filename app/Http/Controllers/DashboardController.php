<?php

namespace App\Http\Controllers;

use App\Services\PayableService;
use App\Services\ProductAnalysisService;
use App\Services\ProductService;
use App\Services\ReceivableService;
use App\Services\SalesReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SalesReportService $reports, ReceivableService $receivables, PayableService $payables, ProductService $products, ProductAnalysisService $analysis): View
    {
        $now = CarbonImmutable::now();

        $month = $request->filled('month')
            ? CarbonImmutable::createFromFormat('Y-m', (string) $request->query('month'))->startOfMonth()
            : $now->startOfMonth();

        if ($month->isAfter($now)) {
            $month = $now->startOfMonth();
        }

        return view('dashboard', [
            'periods' => $reports->periods($now),
            'month' => $month,
            'daily' => $reports->daily($month),
            'monthSummary' => $reports->summary($month, $month->endOfMonth()),
            'vat' => $reports->vat($month),
            'receivables' => $receivables->total(),
            'payables' => $payables->total(),
            'overduePayables' => $payables->overdueCount(),
            'lowStock' => $products->lowStockCount(),
            'deadCapital' => $analysis->deadStockCapital(90),
            'bySource' => $reports->bySource($month, $month->endOfMonth()),
            'byCategory' => $reports->byCategory($month, $month->endOfMonth()),
            'previousMonth' => $month->subMonth(),
            'nextMonth' => $month->addMonth()->isAfter($now) ? null : $month->addMonth(),
        ]);
    }
}
