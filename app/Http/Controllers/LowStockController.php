<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMinStocksRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LowStockController extends Controller
{
    public function index(ProductService $products): View
    {
        return view('stock.low', ['products' => $products->lowStock()]);
    }

    /** "Atur stok minimum": every product with its minimum, filtered by search and category. */
    public function settings(Request $request): View
    {
        return view('stock.minimum', [
            'products' => Product::search($request->query('q'))
                ->when($request->integer('category_id'), fn ($query, $id) => $query->where('category_id', $id))
                ->orderBy('name')
                ->paginate(30)
                ->withQueryString(),
            'categories' => Category::ordered()->get(),
            'search' => $request->query('q'),
        ]);
    }

    public function update(UpdateMinStocksRequest $request, ProductService $products): RedirectResponse
    {
        $changed = $products->updateMinStocks($request->minimums());

        return back()->with('success', $changed === 0 ? 'Tidak ada stok minimum yang berubah.' : "Stok minimum {$changed} produk disimpan.");
    }
}
