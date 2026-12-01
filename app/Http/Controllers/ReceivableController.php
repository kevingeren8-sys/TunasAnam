<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceivePaymentRequest;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\ReceivableService;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReceivableController extends Controller
{
    public function index(ReceivableService $receivables): View
    {
        $customers = $receivables->customers();

        return view('receivables.index', [
            'customers' => $customers,
            'total' => $customers->sum('balance'),
        ]);
    }

    public function show(Customer $customer, ReceivableService $receivables): View
    {
        $sales = $receivables->openSales($customer);

        return view('receivables.show', [
            'customer' => $customer,
            'sales' => $sales,
            'balance' => $sales->sum('balance'),
            'recentPayments' => Payment::query()
                ->whereHas('sale', fn ($sale) => $sale->whereBelongsTo($customer))
                ->with(['sale', 'user'])
                ->latest('paid_at')->latest('id')
                ->limit(15)
                ->get(),
        ]);
    }

    public function store(ReceivePaymentRequest $request, Customer $customer, ReceivableService $receivables): RedirectResponse
    {
        $payments = $receivables->receive($customer, (int) $request->validated('amount'), $request->user(), $request->validated('note'));

        return redirect()->route('receivables.show', $customer)->with('success', sprintf(
            'Pembayaran %s diterima untuk %d faktur.', Rupiah::format($payments->sum('amount')), $payments->count(),
        ));
    }
}
