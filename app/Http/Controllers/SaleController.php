<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Http\Requests\VoidSaleRequest;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $sales = Sale::query()
            ->with(['user', 'customer'])
            ->withCount('items')
            ->unless($user->isAdmin(), fn ($query) => $query->whereBelongsTo($user))
            ->when($request->integer('customer_id'), fn ($query, $id) => $query->where('customer_id', $id))
            ->when(trim((string) $request->query('q')), function ($query, $term) {
                $like = '%'.mb_strtolower($term).'%';
                $query->where(fn ($q) => $q
                    ->whereRaw('LOWER(invoice_number) LIKE ?', [$like])
                    ->orWhereHas('customer', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', [$like])));
            })
            ->when($request->date('date'), fn ($query, $date) => $query->whereDate('created_at', $date))
            ->when(SaleStatus::tryFrom((string) $request->query('status')), fn ($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'statuses' => SaleStatus::cases(),
            'filteredCustomer' => Customer::find($request->integer('customer_id')),
        ]);
    }

    public function show(Sale $sale): View
    {
        Gate::authorize('view', $sale);

        return view('sales.show', ['sale' => $sale->load(['items', 'user', 'customer', 'voidedBy'])]);
    }

    public function void(VoidSaleRequest $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $sales->void($sale, $request->user(), $request->validated('void_reason'));

        return redirect()->route('sales.show', $sale)->with('success', 'Penjualan dibatalkan dan stok dikembalikan.');
    }
}
