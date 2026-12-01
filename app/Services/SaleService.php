<?php

namespace App\Services;

use App\Enums\PriceSource;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private StockService $stock, private PricingService $pricing, private PriceGuard $guard) {}

    /**
     * Creates the sale, its items and the stock movements in one transaction.
     * Product rows are locked and prices are worked out again inside the transaction,
     * so two cashiers cannot sell the same last item and a HET change mid-checkout is respected.
     *
     * @param  array{customer_id?: ?int, rounded?: bool, items: array<int, array{quantity: int, discount?: ?int, price?: ?int}>}  $cart
     *
     * With $credit (bayar sebagian / tempo, customers only) the amount paid may be lower than the total, even 0;
     * the rest stays on the sale as balance (piutang). Omzet and PPN still count on the sale date.
     *
     * @throws ValidationException when the cart is empty, stock is short, payment is too low,
     *                             or a cashier's price needs an admin's approval (see PriceGuard)
     */
    public function checkout(User $cashier, array $cart, int $paid, bool $credit = false): Sale
    {
        $items = array_filter($cart['items'] ?? [], fn (array $item) => $item['quantity'] > 0);

        if ($items === []) {
            throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
        }

        $customer = isset($cart['customer_id']) ? Customer::with('categoryDiscounts.category')->find($cart['customer_id']) : null;

        // Prices at the till are set by the admin: a cashier sells at the automatic price only.
        if (! $cashier->isAdmin()) {
            $items = array_map(fn (array $item) => ['quantity' => $item['quantity']], $items);
        }
        $rounded = (bool) ($cart['rounded'] ?? false);

        return DB::transaction(function () use ($cashier, $items, $paid, $credit, $customer, $rounded) {
            $products = Product::whereIn('id', array_keys($items))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($items)) {
                throw ValidationException::withMessages(['cart' => 'Ada produk di keranjang yang sudah tidak tersedia.']);
            }

            $lastPrices = $customer
                ? $customer->prices()->whereIn('product_id', $products->keys())->get()->keyBy('product_id')
                : collect();

            $lines = $products->map(function (Product $product) use ($items, $customer, $lastPrices, $rounded, $cashier) {
                $item = $items[$product->id];

                if ($product->het === null) {
                    throw ValidationException::withMessages(['cart' => "{$product->name} belum punya HET, jadi belum bisa dijual."]);
                }

                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'cart' => InsufficientStockException::for($product, $item['quantity'])->getMessage(),
                    ]);
                }

                $quote = $this->pricing->quote(
                    $product, $customer, $lastPrices->get($product->id),
                    $item['discount'] ?? null, $item['price'] ?? null, $rounded,
                );

                if (! $cashier->isAdmin() && $this->guard->needsApproval($product, $quote->unitPrice, $item['quantity'])) {
                    throw ValidationException::withMessages(['cart' => PriceGuard::message($product)]);
                }

                return (object) ['product' => $product, 'quantity' => $item['quantity'], 'quote' => $quote];
            });

            $total = $lines->sum(fn ($line) => $line->quote->unitPrice * $line->quantity);

            if ($paid < $total && ! $credit) {
                throw ValidationException::withMessages(['paid' => 'Uang dibayar kurang dari total belanja.']);
            }

            if ($paid < $total && ! $customer) {
                throw ValidationException::withMessages(['paid' => 'Bayar tempo hanya untuk customer. Pembeli umum harus bayar lunas.']);
            }

            $received = min($paid, $total);

            $rate = (int) config('pos.ppn_rate');
            $dpp = intdiv(2 * $total * 100 + (100 + $rate), 2 * (100 + $rate));

            $sale = $cashier->sales()->create([
                'customer_id' => $customer?->id,
                'total' => $total,
                'rounded' => $rounded,
                'dpp' => $dpp,
                'tax_amount' => $total - $dpp,
                'paid' => $paid,
                'change' => $paid - $received,
                'balance' => $total - $received,
                'status' => SaleStatus::Completed,
            ]);

            if ($received > 0) {
                $sale->payments()->create(['user_id' => $cashier->id, 'amount' => $received, 'paid_at' => now()]);
            }

            $sale->update(['invoice_number' => sprintf('INV-%s-%05d', now()->format('Ymd'), $sale->id)]);

            foreach ($lines as $line) {
                $item = $sale->items()->create([
                    'product_id' => $line->product->id,
                    'product_sku' => $line->product->sku,
                    'product_name' => $line->product->name,
                    'het' => $line->quote->het,
                    'discount_bp' => $line->quote->discountBp,
                    'price_source' => $line->quote->source,
                    'unit_price' => $line->quote->unitPrice,
                    'quantity' => $line->quantity,
                    'subtotal' => $line->quote->unitPrice * $line->quantity,
                ]);

                $item->setRelation('product', $line->product);
                $this->stock->recordSale($item, $sale, $cashier);

                if ($customer) {
                    $this->rememberPrice($customer, $line->product, $line->quote, $cashier);
                }
            }

            return $sale;
        });
    }

    /**
     * Marks a completed sale as voided and returns its items to stock. It leaves the receivables;
     * payments already received stay recorded so the shop knows what to give back.
     */
    public function void(Sale $sale, User $admin, ?string $reason = null): Sale
    {
        return DB::transaction(function () use ($sale, $admin, $reason) {
            $locked = Sale::whereKey($sale->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isVoided()) {
                throw ValidationException::withMessages(['sale' => 'Penjualan ini sudah dibatalkan.']);
            }

            $locked->forceFill([
                'status' => SaleStatus::Voided,
                'voided_at' => now(),
                'voided_by' => $admin->getKey(),
                'void_reason' => $reason,
                'balance' => 0,
            ])->save();

            foreach ($locked->items()->with('product')->get() as $item) {
                $this->stock->recordVoid($item, $locked, $admin);
            }

            return $locked;
        });
    }

    private function rememberPrice(Customer $customer, Product $product, PriceQuote $quote, User $user): void
    {
        CustomerPrice::updateOrCreate(
            ['customer_id' => $customer->id, 'product_id' => $product->id],
            [
                'unit_price' => $quote->unitPrice,
                'het' => $quote->het,
                'discount_bp' => $quote->source === PriceSource::Manual ? null : $quote->discountBp,
                'updated_by' => $user->id,
            ],
        );
    }
}
