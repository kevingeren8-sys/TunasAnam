<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('source');
            $table->unsignedBigInteger('unit_cost');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('remaining');
            $table->timestamp('received_at');
            $table->timestamps();

            $table->index(['product_id', 'remaining']);
        });

        Schema::create('sale_item_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_batch_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_cost');
            $table->timestamps();
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->unsignedBigInteger('cost_total')->default(0)->after('subtotal');
        });

        // Stock that existed before FIFO tracking becomes one opening batch per product with unknown (0) cost,
        // so products.stock always equals the sum of remaining batch quantities.
        $now = now();
        DB::table('products')->where('stock', '>', 0)->orderBy('id')->each(function ($product) use ($now) {
            DB::table('stock_batches')->insert([
                'product_id' => $product->id,
                'source' => 'opening',
                'unit_cost' => 0,
                'quantity' => $product->stock,
                'remaining' => $product->stock,
                'received_at' => $product->created_at ?? $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('cost_total');
        });
        Schema::dropIfExists('sale_item_batches');
        Schema::dropIfExists('stock_batches');
    }
};
