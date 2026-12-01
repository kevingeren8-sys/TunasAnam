<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaySupplierRequest;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\PayableService;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PayableController extends Controller
{
    public function index(PayableService $payables): View
    {
        $suppliers = $payables->suppliers();

        return view('payables.index', [
            'suppliers' => $suppliers,
            'total' => $suppliers->sum('balance'),
        ]);
    }

    public function show(Supplier $supplier, PayableService $payables): View
    {
        $purchases = $payables->openPurchases($supplier);

        return view('payables.show', [
            'supplier' => $supplier,
            'purchases' => $purchases,
            'balance' => $purchases->sum('balance'),
            'recentPayments' => SupplierPayment::query()
                ->whereHas('purchase', fn ($purchase) => $purchase->whereBelongsTo($supplier))
                ->with(['purchase', 'user'])
                ->latest('paid_at')->latest('id')
                ->limit(15)
                ->get(),
        ]);
    }

    public function store(PaySupplierRequest $request, Purchase $purchase, PayableService $payables): RedirectResponse
    {
        $payment = $payables->pay($purchase, (int) $request->validated('amount'), $request->user(), $request->validated('note'));

        return back()->with('success', 'Pembayaran '.Rupiah::format($payment->amount).' untuk faktur '.$purchase->invoice_number.' dicatat.');
    }
}
