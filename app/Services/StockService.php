<?php

namespace App\Services;

use App\Enums\AdjustmentReason;
use App\Enums\StockBatchSource;
use App\Enums\StockMovementType;
use App\Enums\TaxMode;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;

/**
 * The only place where products.stock may change. Every change locks the product row,
 * updates the stock, keeps the FIFO stock_batches in sync and writes a stock_movements row,
 * all inside one transaction. Invariant: products.stock = sum(stock_batches.remaining).
 */
class StockService
{
    public function recordPurchase(PurchaseItem $item, Purchase $purchase, User $user): StockMovement
    {
        $this->ensurePositive($item->quantity);

        return $this->receive(
            $item->product,
            $item->quantity,
            $item->unit_cost,
            $user,
            StockMovementType::Purchase,
            StockBatchSource::Purchase,
            purchaseItem: $item,
            purchase: $purchase,
        );
    }

    /**
     * Takes back the units of a cancelled Barang Masuk line. Only allowed while its batch is untouched,
     * so no sale or adjustment ever used units (or cost) from the wrong invoice.
     *
     * @throws ValidationException when some of the batch has already been sold or taken
     */
    public function recordPurchaseCancel(PurchaseItem $item, Purchase $purchase, User $user): StockMovement
    {
        return DB::transaction(function () use ($item, $purchase, $user) {
            $locked = $this->lock($item->product);

            $batch = StockBatch::where('purchase_item_id', $item->id)->lockForUpdate()->firstOrFail();

            if ($batch->remaining !== $batch->quantity) {
                throw ValidationException::withMessages([
                    'purchase' => "Faktur tidak bisa dibatalkan: sebagian {$item->product->name} sudah terjual atau dikurangi.",
                ]);
            }

            $batch->update(['remaining' => 0]);

            return $this->writeMovement($item->product, $locked, -$batch->quantity, StockMovementType::PurchaseCancel, $user, purchase: $purchase);
        });
    }

    /**
     * A negative delta removes stock from the oldest batches; a positive delta adds a batch
     * valued at the most recent batch cost (there is no invoice for found goods).
     */
    public function adjust(Product $product, int $delta, AdjustmentReason $reason, User $user, ?string $note = null): StockMovement
    {
        if ($delta === 0) {
            throw new InvalidArgumentException('Jumlah penyesuaian tidak boleh 0.');
        }

        if ($delta > 0) {
            $lastCost = (int) $product->stockBatches()->valid()->latest('received_at')->latest('id')->value('unit_cost');

            return $this->receive($product, $delta, $lastCost, $user, StockMovementType::Adjustment, StockBatchSource::Adjustment, reason: $reason, note: $note);
        }

        return DB::transaction(function () use ($product, $delta, $reason, $user, $note) {
            $locked = $this->lock($product);
            $this->takeFromBatches($locked, -$delta);

            return $this->writeMovement($product, $locked, $delta, StockMovementType::Adjustment, $user, reason: $reason, note: $note);
        });
    }

    /**
     * Takes the sold quantity from the oldest batches and stores the cost (HPP) on the sale item.
     */
    public function recordSale(SaleItem $item, Sale $sale, User $user): StockMovement
    {
        $this->ensurePositive($item->quantity);

        return DB::transaction(function () use ($item, $sale, $user) {
            $locked = $this->lock($item->product);

            $costTotal = 0;
            foreach ($this->takeFromBatches($locked, $item->quantity) as [$batch, $quantity]) {
                $item->batches()->create([
                    'stock_batch_id' => $batch->id,
                    'quantity' => $quantity,
                    'unit_cost' => $batch->unit_cost,
                ]);
                $costTotal += $batch->unit_cost * $quantity;
            }

            $item->update(['cost_total' => $costTotal]);

            return $this->writeMovement($item->product, $locked, -$item->quantity, StockMovementType::Sale, $user, sale: $sale);
        });
    }

    /**
     * Puts voided quantities back into the exact batches they were taken from.
     */
    public function recordVoid(SaleItem $item, Sale $sale, User $user): StockMovement
    {
        return DB::transaction(function () use ($item, $sale, $user) {
            $locked = $this->lock($item->product);

            foreach ($item->batches()->with('stockBatch')->get() as $allocation) {
                $allocation->stockBatch->increment('remaining', $allocation->quantity);
            }

            return $this->writeMovement($item->product, $locked, $item->quantity, StockMovementType::Void, $user, sale: $sale);
        });
    }

    /**
     * FIFO cost of the next $quantity units, without taking them. Null if there is not enough stock.
     */
    public function peekCost(Product $product, int $quantity): ?int
    {
        $cost = 0;
        $needed = $quantity;

        $batches = $product->stockBatches()
            ->where('remaining', '>', 0)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get(['unit_cost', 'remaining']);

        foreach ($batches as $batch) {
            if ($needed === 0) {
                break;
            }
            $take = min($needed, $batch->remaining);
            $cost += $take * $batch->unit_cost;
            $needed -= $take;
        }

        return $needed === 0 ? $cost : null;
    }

    /**
     * What the shop paid for the next $quantity units (FIFO), as on the supplier invoices: VAT included when the
     * invoice had PPN. Shown to the admin at the till so it compares directly with the VAT-inclusive selling price.
     * Batches without an invoice (opening stock, adjustments) count at their recorded cost. Null if stock is short.
     */
    public function peekPurchasePrice(Product $product, int $quantity): ?int
    {
        $rate = (int) config('pos.ppn_rate');
        $total = 0;
        $needed = $quantity;

        $batches = $product->stockBatches()
            ->with('purchaseItem.purchase')
            ->where('remaining', '>', 0)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();

        foreach ($batches as $batch) {
            if ($needed === 0) {
                break;
            }

            $item = $batch->purchaseItem;
            $unitPrice = match ($item?->purchase->tax_mode) {
                TaxMode::Inclusive, TaxMode::None => $item->unit_price,
                TaxMode::Exclusive => intdiv(2 * $item->unit_price * (100 + $rate) + 100, 200),
                null => $batch->unit_cost,
            };

            $take = min($needed, $batch->remaining);
            $total += $take * $unitPrice;
            $needed -= $take;
        }

        return $needed === 0 ? $total : null;
    }

    private function receive(
        Product $product,
        int $quantity,
        int $unitCost,
        User $user,
        StockMovementType $type,
        StockBatchSource $source,
        ?PurchaseItem $purchaseItem = null,
        ?Purchase $purchase = null,
        ?AdjustmentReason $reason = null,
        ?string $note = null,
    ): StockMovement {
        if ($unitCost < 0) {
            throw new InvalidArgumentException('Harga modal tidak boleh minus.');
        }

        return DB::transaction(function () use ($product, $quantity, $unitCost, $user, $type, $source, $purchaseItem, $purchase, $reason, $note) {
            $locked = $this->lock($product);

            $locked->stockBatches()->create([
                'purchase_item_id' => $purchaseItem?->id,
                'source' => $source,
                'unit_cost' => $unitCost,
                'quantity' => $quantity,
                'remaining' => $quantity,
                'received_at' => now(),
            ]);

            return $this->writeMovement($product, $locked, $quantity, $type, $user, purchase: $purchase, reason: $reason, note: $note);
        });
    }

    /**
     * @return list<array{StockBatch, int}> batches taken from, oldest first, with the quantity taken
     */
    private function takeFromBatches(Product $locked, int $quantity): array
    {
        if ($locked->stock < $quantity) {
            throw InsufficientStockException::for($locked, $quantity);
        }

        $batches = $locked->stockBatches()
            ->where('remaining', '>', 0)
            ->orderBy('received_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $taken = [];
        $needed = $quantity;

        foreach ($batches as $batch) {
            if ($needed === 0) {
                break;
            }

            $take = min($needed, $batch->remaining);
            $batch->decrement('remaining', $take);
            $taken[] = [$batch, $take];
            $needed -= $take;
        }

        if ($needed > 0) {
            throw new LogicException("Stok batch produk #{$locked->id} tidak sinkron dengan stok produk.");
        }

        return $taken;
    }

    private function lock(Product $product): Product
    {
        return Product::whereKey($product->getKey())->lockForUpdate()->firstOrFail();
    }

    private function writeMovement(
        Product $product,
        Product $locked,
        int $delta,
        StockMovementType $type,
        User $user,
        ?Sale $sale = null,
        ?Purchase $purchase = null,
        ?AdjustmentReason $reason = null,
        ?string $note = null,
    ): StockMovement {
        $newStock = $locked->stock + $delta;

        if ($newStock < 0) {
            throw InsufficientStockException::for($locked, abs($delta));
        }

        $locked->forceFill(['stock' => $newStock])->save();
        $product->setRawAttributes($locked->getAttributes(), true);

        return $locked->stockMovements()->create([
            'type' => $type,
            'quantity' => $delta,
            'stock_after' => $newStock,
            'reason' => $reason,
            'note' => $note,
            'sale_id' => $sale?->getKey(),
            'purchase_id' => $purchase?->getKey(),
            'user_id' => $user->getKey(),
        ]);
    }

    private function ensurePositive(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Jumlah harus lebih dari 0.');
        }
    }
}
