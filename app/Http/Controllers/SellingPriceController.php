<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSellingPriceRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

class SellingPriceController extends Controller
{
    public function update(UpdateSellingPriceRequest $request, Product $product): RedirectResponse
    {
        $product->update(['general_discount_bp' => (int) $request->validated('general_discount_bp')]);

        return redirect()->route('products.show', $product)->with('success', 'Harga jual umum diperbarui.');
    }
}
