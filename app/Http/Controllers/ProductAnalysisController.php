<?php

namespace App\Http\Controllers;

use App\Services\ProductAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductAnalysisController extends Controller
{
    public function __invoke(Request $request, ProductAnalysisService $analysis): View
    {
        $days = in_array($request->integer('days'), ProductAnalysisService::PERIODS, true) ? $request->integer('days') : 30;
        $deadAfter = in_array($request->integer('dead'), ProductAnalysisService::DEAD_AFTER, true) ? $request->integer('dead') : 90;
        $deadStock = $analysis->deadStock($deadAfter);

        return view('reports.products', [
            'days' => $days,
            'deadAfter' => $deadAfter,
            'fastMovers' => $analysis->fastMovers($days),
            'deadStock' => $deadStock,
            'deadCapital' => $deadStock->sum('capital'),
        ]);
    }
}
