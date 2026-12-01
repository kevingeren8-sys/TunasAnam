<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\PurchaseItem;
use Illuminate\Support\Collection;

/**
 * New products start with SKU and name only: no HET, no stock, no cost. Stock, cost (per supplier
 * invoice) and the HET come in through Barang Masuk.
 */
class ProductService
{
    /**
     * A new product sells at its pricelist (HET) to walk-in buyers: general discount 0 until the admin sets
     * a general price on the product page.
     *
     * @param  array{sku: string, name: string, category_id: int}  $data
     */
    public function create(array $data): Product
    {
        $category = Category::findOrFail($data['category_id']);

        return Product::create([
            'sku' => trim($data['sku']),
            'name' => trim($data['name']),
            'category_id' => $category->id,
            'general_discount_bp' => 0,
        ]);
    }

    /**
     * Watched products at or below their minimum stock, the biggest shortage first,
     * each with the last (not cancelled) Barang Masuk line so the admin knows where to reorder.
     *
     * @return Collection<int, Product>
     */
    public function lowStock(): Collection
    {
        $products = Product::lowOnStock()
            ->orderByRaw('min_stock - stock DESC')
            ->orderBy('name')
            ->get();

        $lastItemIds = PurchaseItem::query()
            ->whereIn('product_id', $products->modelKeys())
            ->whereHas('purchase', fn ($purchase) => $purchase->active())
            ->groupBy('product_id')
            ->selectRaw('MAX(id) as id')
            ->pluck('id');

        $lastItems = PurchaseItem::with('purchase.supplier')->whereIn('id', $lastItemIds)->get()->keyBy('product_id');

        return $products->each(fn (Product $product) => $product->setRelation('lastPurchaseItem', $lastItems->get($product->id)));
    }

    /**
     * Saves the minimum stock of many products at once ("Atur stok minimum"); null = not watched.
     *
     * @param  array<int, ?int>  $minimums  [product id => minimum stock or null]
     * @return int number of products whose minimum changed
     */
    public function updateMinStocks(array $minimums): int
    {
        $changed = 0;

        foreach (Product::whereIn('id', array_keys($minimums))->get() as $product) {
            $product->min_stock = $minimums[$product->id];

            if ($product->isDirty('min_stock')) {
                $product->save();
                $changed++;
            }
        }

        return $changed;
    }

    public function lowStockCount(): int
    {
        return Product::lowOnStock()->count();
    }
}
