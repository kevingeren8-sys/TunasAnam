<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cart for the checkout screen, kept in the session:
 * ['customer_id' => ?int, 'rounded' => bool, 'items' => [product_id => ['quantity' => int, 'discount' => ?int, 'price' => ?int]]]
 * 'discount' is a discount an admin picked or typed at the till (basis points), 'price' an admin's manual price;
 * null means "automatic". A cashier always sells at the automatic price.
 */
class CartService
{
    private const KEY = 'pos.cart';

    public function __construct(private Session $session, private PricingService $pricing, private StockService $stock) {}

    /** @return array{customer_id: ?int, rounded: bool, items: array<int, array{quantity: int, discount: ?int, price: ?int}>} */
    public function contents(): array
    {
        return $this->session->get(self::KEY, []) + ['customer_id' => null, 'rounded' => false, 'items' => []];
    }

    public function customer(): ?Customer
    {
        $id = $this->contents()['customer_id'];

        return $id ? Customer::with('categoryDiscounts.category')->find($id) : null;
    }

    /**
     * Switching buyer drops the discounts picked for the previous buyer; prices become automatic again.
     */
    public function setCustomer(?Customer $customer): void
    {
        $cart = $this->contents();
        $cart['customer_id'] = $customer?->id;

        foreach ($cart['items'] as $id => $item) {
            $cart['items'][$id]['discount'] = null;
        }

        $this->save($cart);
    }

    public function isRounded(): bool
    {
        return $this->contents()['rounded'];
    }

    public function setRounded(bool $rounded): void
    {
        $cart = $this->contents();
        $cart['rounded'] = $rounded;
        $this->save($cart);
    }

    public function add(Product $product, int $quantity = 1): void
    {
        $cart = $this->contents();
        $item = $cart['items'][$product->id] ?? ['quantity' => 0, 'discount' => null, 'price' => null];
        $item['quantity'] += $quantity;
        $cart['items'][$product->id] = $item;
        $this->save($cart);
    }

    public function update(Product $product, int $quantity, ?int $discount, ?int $price): void
    {
        $cart = $this->contents();

        if ($quantity <= 0) {
            unset($cart['items'][$product->id]);
        } else {
            $cart['items'][$product->id] = ['quantity' => $quantity, 'discount' => $discount, 'price' => $price];
        }

        $this->save($cart);
    }

    public function remove(Product $product): void
    {
        $cart = $this->contents();
        unset($cart['items'][$product->id]);
        $this->save($cart);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    /** @return array<int, int> [product_id => quantity] */
    public function quantities(): array
    {
        return array_map(fn (array $item) => $item['quantity'], $this->contents()['items']);
    }

    /**
     * Each line also carries the price this customer paid last time (previous_price, previous_at) and what the shop
     * paid the supplier per unit for these units (purchase_price, FIFO, as on the invoices; only ever shown to an admin).
     * PriceGuard still compares the DPP with the FIFO cost without VAT.
     *
     * @return Collection<int, object{product: Product, quantity: int, discount: ?int, manual_price: ?int, quote: PriceQuote, subtotal: int,
     *     needs_approval: bool, purchase_price: ?int, previous_price: ?int, previous_at: ?Carbon, discount_options: list<int>}>
     */
    public function lines(): Collection
    {
        $cart = $this->contents();
        $customer = $this->customer();
        $products = Product::whereIn('id', array_keys($cart['items']))->orderBy('name')->get();
        $lastPrices = $this->lastPrices($customer, $products->modelKeys());

        return $products->map(function (Product $product) use ($cart, $customer, $lastPrices) {
            $item = $cart['items'][$product->id];
            $last = $lastPrices->get($product->id);
            $quote = $this->pricing->quote($product, $customer, $last, $item['discount'], $item['price'], $cart['rounded']);
            $cost = $this->stock->peekCost($product, $item['quantity']);
            $paid = $this->stock->peekPurchasePrice($product, $item['quantity']);

            return (object) [
                'product' => $product,
                'quantity' => $item['quantity'],
                'discount' => $item['discount'],
                'manual_price' => $item['price'],
                'quote' => $quote,
                'subtotal' => $quote->unitPrice * $item['quantity'],
                'needs_approval' => $cost !== null && PriceGuard::isBelowCost($quote->unitPrice * $item['quantity'], $cost),
                'purchase_price' => $paid === null ? null : intdiv(2 * $paid + $item['quantity'], 2 * $item['quantity']),
                'previous_price' => $last?->unit_price,
                'previous_at' => $last?->updated_at,
                'discount_options' => $this->pricing->discountOptions($product, $customer),
            ];
        });
    }

    /**
     * @param  list<int>  $productIds
     * @return Collection<int, CustomerPrice> keyed by product_id
     */
    public function lastPrices(?Customer $customer, array $productIds): Collection
    {
        if (! $customer || $productIds === []) {
            return collect();
        }

        return $customer->prices()->whereIn('product_id', $productIds)->get()->keyBy('product_id');
    }

    private function save(array $cart): void
    {
        $this->session->put(self::KEY, $cart);
    }
}
