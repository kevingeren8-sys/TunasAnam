<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSellingPriceRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

class SellingPriceController extends Controller
{
    public function update(UpdateSellingPriceRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->priceData());

        return redirect()->route('products.show', $product)->with('success', 'Harga jual umum diperbarui.');
    }
}
