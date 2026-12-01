<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Utang supplier: a Barang Masuk invoice may be paid later (tempo) with a due date. Every amount paid to a
 * supplier is a supplier_payments row; purchases.balance is what the shop still owes on that invoice.
 * Existing invoices (not cancelled) were paid in full.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->unsignedSmallInteger('payment_terms_days')->nullable();
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->date('due_date')->nullable()->index();
            $table->unsignedBigInteger('balance')->default(0)->index();
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->timestamp('paid_at')->index();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        DB::table('supplier_payments')->insertUsing(
            ['purchase_id', 'user_id', 'amount', 'paid_at', 'created_at', 'updated_at'],
            DB::table('purchases')->whereNull('cancelled_at')->where('total', '>', 0)
                ->select(['id', 'user_id', 'total', 'created_at', 'created_at', 'created_at']),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropIndex(['due_date']);
            $table->dropIndex(['balance']);
            $table->dropColumn(['due_date', 'balance']);
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn('payment_terms_days');
        });
    }
};
