<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCustomerPriceRequest;
use App\Models\Customer;
use App\Models\CustomerPrice;
use Illuminate\Http\RedirectResponse;

class CustomerPriceController extends Controller
{
    /**
     * Admin sets a fixed price for this customer, valid while the product's current HET stays the same.
     */
    public function update(UpdateCustomerPriceRequest $request, Customer $customer, CustomerPrice $price): RedirectResponse
    {
        $price->update([
            'unit_price' => (int) $request->validated('unit_price'),
            'het' => $price->product->het,
            'discount_bp' => null,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Harga '.$price->product->name.' untuk '.$customer->name.' diperbarui.');
    }

    public function destroy(Customer $customer, CustomerPrice $price): RedirectResponse
    {
        $price->delete();

        return back()->with('success', 'Harga khusus dihapus. Transaksi berikutnya memakai diskon default customer.');
    }
}
