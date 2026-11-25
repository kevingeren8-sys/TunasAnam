<?php

namespace App\Http\Controllers;

use App\Enums\AdjustmentReason;
use App\Http\Requests\StockAdjustmentRequest;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    public function create(Product $product): View
    {
        return view('stock.adjust', ['product' => $product, 'reasons' => AdjustmentReason::cases()]);
    }

    public function store(StockAdjustmentRequest $request, Product $product, StockService $stock): RedirectResponse
    {
        $stock->adjust(
            $product,
            (int) $request->validated('quantity'),
            AdjustmentReason::from($request->validated('reason')),
            $request->user(),
            $request->validated('note'),
        );

        return redirect()->route('products.show', $product)->with('success', 'Stok berhasil disesuaikan.');
    }
}
