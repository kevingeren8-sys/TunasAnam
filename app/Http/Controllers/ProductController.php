<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        return view('products.index', [
            'products' => Product::search($request->query('q'))
                ->when($request->integer('category_id'), fn ($query, $id) => $query->where('category_id', $id))
                ->orderBy('name')->paginate(20)->withQueryString(),
            'search' => $request->query('q'),
            'categories' => Category::ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return view('products.create', ['categories' => Category::ordered()->get()]);
    }

    public function store(StoreProductRequest $request, ProductService $products): RedirectResponse
    {
        $product = $products->create($request->validated());

        return redirect()->route('products.show', $product)
            ->with('success', 'Produk berhasil ditambahkan. Stok, modal dan HET-nya diisi lewat Barang Masuk.');
    }

    public function show(Product $product): View
    {
        return view('products.show', [
            'product' => $product,
            'lastPurchase' => $product->purchaseItems()->whereHas('purchase', fn ($purchase) => $purchase->active())->with('purchase.supplier')->latest('id')->first(),
            'batches' => $product->stockBatches()
                ->where('remaining', '>', 0)
                ->with('purchaseItem.purchase.supplier')
                ->orderBy('received_at')
                ->orderBy('id')
                ->get(),
            'movements' => $product->stockMovements()->with(['user', 'sale', 'purchase'])->latest('id')->paginate(20),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('products.edit', ['product' => $product, 'categories' => Category::ordered()->get()]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()->route('products.show', $product)->with('success', 'Produk berhasil diperbarui.');
    }
}
