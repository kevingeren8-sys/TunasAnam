<?php

namespace App\Services;

use App\Enums\TaxMode;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Support\Percent;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records supplier invoices (barang masuk). Each line becomes a FIFO stock batch valued at its DPP
 * per unit; input VAT (PPN masukan) is kept on the purchase and never added to the cost,
 * because the shop is PKP and can credit it.
 */
class PurchaseService
{
    /**
     * HET changes made by the last create() call: list of [product name, old HET, new HET].
     *
     * @var list<array{string, int, int}>
     */
    public array $updatedHets = [];

    /**
     * Names of the products created by the last create() call (lines with "+ Produk baru").
     *
     * @var list<string>
     */
    public array $createdProducts = [];

    public function __construct(private StockService $stock, private ProductService $products) {}

    /**
     * @param  array{supplier_id: int, invoice_number: string, invoice_date: string, tax_invoice_number?: string|null,
     *     tax_mode: string, tax_amount?: int|null, notes?: string|null,
     *     payment_type?: 'paid'|'credit', paid_now?: int|null, due_date?: string|null,
     *     items: list<array{product_id: ?int, new_product?: array{sku: string, name: string, category_id: int}|null, quantity: int,
     *     unit_price?: int|null, het?: int|null, supplier_discount_bp?: int|null}>}  $data
     *
     * A line with new_product creates that product (SKU + name + category) in the same transaction, so a failed
     * invoice creates nothing. A line with a supplier discount gets its unit price from HET x (100% - discount).
     * When a line's HET differs from the product's HET, the product HET is updated, so all stock (old batches
     * too) sells at the new HET; each batch keeps its own cost. A product without a HET gets it here.
     *
     * An invoice is paid in full now (default) or on credit (tempo): part or nothing paid now, the rest stays
     * as balance (utang supplier) until its due date. Every amount paid is a supplier_payments row.
     *
     * @throws ValidationException when a product without a HET has no HET on its line,
     *                             or more than the invoice total is paid now
     */
    public function create(array $data, User $user): Purchase
    {
        $this->updatedHets = [];
        $this->createdProducts = [];

        $mode = TaxMode::from($data['tax_mode']);

        return DB::transaction(function () use ($data, $user, $mode) {
            $data['items'] = array_map(function (array $item) {
                if (! empty($item['new_product'])) {
                    $product = $this->products->create($item['new_product']);
                    $this->createdProducts[] = $product->name;
                    $item['product_id'] = $product->id;
                }

                return $item;
            }, $data['items']);

            $amounts = self::calculate($data['items'], $mode, $data['tax_amount'] ?? null);

            $credit = ($data['payment_type'] ?? 'paid') === 'credit';
            $paidNow = $credit ? (int) ($data['paid_now'] ?? 0) : $amounts['total'];

            if ($paidNow > $amounts['total']) {
                throw ValidationException::withMessages([
                    'paid_now' => 'Dibayar sekarang melebihi total faktur '.Rupiah::format($amounts['total']).'.',
                ]);
            }

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'user_id' => $user->id,
                'invoice_number' => $data['invoice_number'],
                'invoice_date' => $data['invoice_date'],
                'tax_invoice_number' => $data['tax_invoice_number'] ?? null,
                'tax_mode' => $mode,
                'subtotal' => $amounts['subtotal'],
                'tax_amount' => $amounts['tax_amount'],
                'total' => $amounts['total'],
                'notes' => $data['notes'] ?? null,
                'due_date' => $credit ? $data['due_date'] : null,
                'balance' => $amounts['total'] - $paidNow,
            ]);

            if ($paidNow > 0) {
                $purchase->payments()->create(['user_id' => $user->id, 'amount' => $paidNow, 'paid_at' => now()]);
            }

            $products = Product::whereIn('id', array_column($data['items'], 'product_id'))->get()->keyBy('id');

            foreach ($amounts['lines'] as $line) {
                $product = $products[$line['product_id']];
                $item = $purchase->items()->create($line);
                $item->setRelation('product', $product);

                $this->stock->recordPurchase($item, $purchase, $user);

                if ($line['het'] === null && $product->het === null) {
                    throw ValidationException::withMessages(['items' => "HET {$product->name} wajib diisi karena produk ini belum punya HET."]);
                }

                if ($line['het'] !== null && $line['het'] !== $product->het) {
                    if ($product->het !== null) {
                        $this->updatedHets[] = [$product->name, $product->het, $line['het']];
                    }
                    $product->forceFill(['het' => $line['het']])->save();
                }
            }

            return $purchase;
        });
    }

    /**
     * Cancels an invoice entered by mistake, so it can be entered again correctly. Only allowed while none
     * of its units have been sold or adjusted; its stock is taken back and it leaves the PPN masukan report.
     * The product HET it may have set is kept; the corrected invoice sets it again. It no longer counts as
     * utang supplier; payments already made stay recorded so the shop knows what to ask back.
     *
     * @throws ValidationException when the invoice is already cancelled or some of its stock was used
     */
    public function cancel(Purchase $purchase, User $user, string $reason): Purchase
    {
        return DB::transaction(function () use ($purchase, $user, $reason) {
            $locked = Purchase::whereKey($purchase->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['purchase' => 'Faktur ini sudah dibatalkan.']);
            }

            foreach ($locked->items()->with('product')->orderBy('product_id')->get() as $item) {
                $this->stock->recordPurchaseCancel($item, $locked, $user);
            }

            $locked->forceFill([
                'cancelled_at' => now(),
                'cancelled_by' => $user->getKey(),
                'cancel_reason' => $reason,
                'balance' => 0,
            ])->save();

            return $locked;
        });
    }

    /**
     * Splits invoice lines into DPP (tax base) and PPN. All amounts are whole Rupiah.
     *
     * @param  list<array{product_id: int, quantity: int, unit_price?: int|null, het?: int|null, supplier_discount_bp?: int|null}>  $items
     * @return array{lines: list<array{product_id: int, quantity: int, het: ?int, supplier_discount_bp: ?int, unit_price: int, unit_cost: int, subtotal: int}>,
     *     subtotal: int, tax_amount: int, total: int}
     */
    public static function calculate(array $items, TaxMode $mode, ?int $taxOverride = null): array
    {
        $rate = (int) config('pos.ppn_rate');
        $lines = [];
        $gross = 0;

        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];
            $het = isset($item['het']) ? (int) $item['het'] : null;
            $discount = isset($item['supplier_discount_bp']) ? (int) $item['supplier_discount_bp'] : null;
            $unitPrice = $discount !== null && $het !== null
                ? Percent::discount($het, $discount)
                : (int) $item['unit_price'];
            $lineGross = $quantity * $unitPrice;
            $gross += $lineGross;

            $dpp = $mode === TaxMode::Inclusive
                ? self::roundDiv($lineGross * 100, 100 + $rate)
                : $lineGross;

            $lines[] = [
                'product_id' => (int) $item['product_id'],
                'quantity' => $quantity,
                'het' => $het,
                'supplier_discount_bp' => $discount,
                'unit_price' => $unitPrice,
                'unit_cost' => self::roundDiv($dpp, $quantity),
                'subtotal' => $dpp,
            ];
        }

        $subtotal = array_sum(array_column($lines, 'subtotal'));

        $tax = match ($mode) {
            TaxMode::Exclusive => self::roundDiv($subtotal * $rate, 100),
            TaxMode::Inclusive => $gross - $subtotal,
            TaxMode::None => 0,
        };

        if ($taxOverride !== null && $mode !== TaxMode::None) {
            $tax = $taxOverride;
        }

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'total' => $subtotal + $tax,
        ];
    }

    /** Integer division rounded half up, for non-negative numbers. */
    private static function roundDiv(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }
}
