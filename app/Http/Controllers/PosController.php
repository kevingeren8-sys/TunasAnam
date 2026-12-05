<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\SetCartCustomerRequest;
use App\Http\Requests\UpdateCartRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Services\CartService;
use App\Services\PricingService;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request, CartService $cart, PricingService $pricing): View
    {
        $customer = $cart->customer();
        $lines = $cart->lines();

        // Products without a HET have no selling price yet, so they are not offered at the till.
        $products = Product::search($request->query('q'))
            ->whereNotNull('het')
            ->when($request->integer('category_id'), fn ($query, $id) => $query->where('category_id', $id))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();
        $lastPrices = $cart->lastPrices($customer, $products->getCollection()->modelKeys());
        $gridPrices = $products->getCollection()->mapWithKeys(fn (Product $product) => [
            $product->id => $pricing->quote($product, $customer, $lastPrices->get($product->id), rounded: $cart->isRounded()),
        ]);

        return view('pos.index', [
            'products' => $products,
            'gridPrices' => $gridPrices,
            'search' => $request->query('q'),
            'customer' => $customer,
            'categories' => Category::ordered()->get(),
            'rounded' => $cart->isRounded(),
            'lines' => $lines,
            'inCart' => $lines->mapWithKeys(fn ($line) => [$line->product->id => $line->quantity]),
            'total' => $lines->sum('subtotal'),
        ]);
    }

    public function setCustomer(SetCartCustomerRequest $request, CartService $cart): RedirectResponse
    {
        $id = $request->validated('customer_id');
        $cart->setCustomer($id ? Customer::findOrFail($id) : null);

        return back();
    }

    public function toggleRounding(Request $request, CartService $cart): RedirectResponse
    {
        $cart->setRounded($request->boolean('rounded'));

        return back();
    }

    public function add(AddToCartRequest $request, CartService $cart): RedirectResponse
    {
        $cart->add(Product::findOrFail($request->validated('product_id')), (int) ($request->validated('quantity') ?? 1));

        return back();
    }

    public function update(UpdateCartRequest $request, Product $product, CartService $cart): RedirectResponse
    {
        $data = $request->validated();

        $cart->update(
            $product,
            (int) $data['quantity'],
            isset($data['discount']) ? (int) $data['discount'] : null,
            isset($data['price']) ? (int) $data['price'] : null,
        );

        return back();
    }

    public function remove(Product $product, CartService $cart): RedirectResponse
    {
        $cart->remove($product);

        return back();
    }

    public function clear(CartService $cart): RedirectResponse
    {
        $cart->clear();

        return back();
    }

    public function checkout(CheckoutRequest $request, CartService $cart, SaleService $sales): RedirectResponse
    {
        $sale = $sales->checkout($request->user(), $cart->contents(), (int) $request->validated('paid'), $request->boolean('credit'));

        $cart->clear();

        return redirect()->route('sales.show', $sale)->with('success', 'Transaksi berhasil disimpan.');
    }
}
