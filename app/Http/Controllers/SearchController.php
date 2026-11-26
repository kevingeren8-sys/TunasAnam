<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Support\Percent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Small JSON lookups for the type-to-search fields (<x-combobox>). Session-authenticated,
 * at most LIMIT results, never a public API.
 */
class SearchController extends Controller
{
    private const LIMIT = 20;

    public function products(Request $request): JsonResponse
    {
        $results = Product::search($request->query('q'))
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'sku', 'name', 'het', 'stock'])
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'label' => $product->sku.' · '.$product->name,
                'detail' => ($product->het === null ? 'HET belum diisi' : 'HET '.number_format($product->het, 0, ',', '.')).' · stok '.$product->stock,
                'het' => $product->het,
            ]);

        return response()->json(['results' => $results]);
    }

    public function suppliers(Request $request): JsonResponse
    {
        $results = $this->byName(Supplier::query(), $request->query('q'))
            ->get(['id', 'name', 'phone'])
            ->map(fn (Supplier $supplier) => [
                'id' => $supplier->id,
                'label' => $supplier->name,
                'detail' => $supplier->phone,
            ]);

        return response()->json(['results' => $results]);
    }

    public function customers(Request $request): JsonResponse
    {
        $results = $this->byName(Customer::query(), $request->query('q'))
            ->get(['id', 'name', 'phone', 'default_discount_bp'])
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'label' => $customer->name,
                'detail' => 'diskon '.Percent::format($customer->default_discount_bp).($customer->phone ? ' · '.$customer->phone : ''),
            ]);

        return response()->json(['results' => $results]);
    }

    private function byName($query, ?string $term)
    {
        if (filled($term)) {
            $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower(trim($term)).'%']);
        }

        return $query->orderBy('name')->limit(self::LIMIT);
    }
}
