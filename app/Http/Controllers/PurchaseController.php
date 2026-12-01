<?php

namespace App\Http\Controllers;

use App\Enums\TaxMode;
use App\Http\Requests\CancelPurchaseRequest;
use App\Http\Requests\StorePurchaseRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $purchases = Purchase::query()
            ->with('supplier')
            ->withCount('items')
            ->when($request->integer('supplier_id'), fn ($query, $id) => $query->where('supplier_id', $id))
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        // Labels for products/supplier already filled in (preselected, or kept after a validation error).
        $productIds = collect($request->old('items', []))->pluck('product_id')
            ->push($request->integer('product_id'))
            ->filter()
            ->unique();

        return view('purchases.create', [
            'hasSuppliers' => Supplier::exists(),
            'supplierLabel' => Supplier::find($request->old('supplier_id'))?->name ?? '',
            'productLabels' => Product::whereIn('id', $productIds)->get(['id', 'sku', 'name'])
                ->mapWithKeys(fn (Product $p) => [$p->id => $p->sku.' · '.$p->name]),
            'productsWithoutHet' => Product::whereIn('id', $productIds)->whereNull('het')->pluck('id')->all(),
            'preselectedProduct' => Product::find($request->integer('product_id')),
            'taxModes' => TaxMode::cases(),
            'categories' => Category::ordered()->get(),
            'ppnRate' => (int) config('pos.ppn_rate'),
        ]);
    }

    public function store(StorePurchaseRequest $request, PurchaseService $purchases): RedirectResponse
    {
        $purchase = $purchases->create($request->purchaseData(), $request->user());

        $message = 'Barang masuk berhasil disimpan, stok bertambah.';
        if ($purchases->createdProducts !== []) {
            $message .= ' Produk baru: '.implode(', ', $purchases->createdProducts).'.';
        }
        foreach ($purchases->updatedHets as [$name, $old, $new]) {
            $message .= " HET {$name} diperbarui dari ".Rupiah::format($old).' ke '.Rupiah::format($new).'.';
        }

        return redirect()->route('purchases.show', $purchase)->with('success', $message);
    }

    public function show(Purchase $purchase): View
    {
        return view('purchases.show', [
            'purchase' => $purchase->load(['supplier', 'user', 'cancelledBy', 'items.product', 'payments.user']),
        ]);
    }

    public function cancel(CancelPurchaseRequest $request, Purchase $purchase, PurchaseService $purchases): RedirectResponse
    {
        $purchases->cancel($purchase, $request->user(), $request->validated('cancel_reason'));

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'Faktur dibatalkan dan stoknya ditarik kembali. Silakan input ulang faktur yang benar.');
    }
}
