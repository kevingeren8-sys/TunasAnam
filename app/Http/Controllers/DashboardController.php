<?php

namespace App\Http\Controllers;

use App\Services\SalesReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SalesReportService $reports): View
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
            'bySource' => $reports->bySource($month, $month->endOfMonth()),
            'previousMonth' => $month->subMonth(),
            'nextMonth' => $month->addMonth()->isAfter($now) ? null : $month->addMonth(),
        ]);
    }
}
