<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Receivables (piutang): a sale to a customer may be paid partly or later. Every amount received,
 * at checkout or afterwards, is a payments row; sales.balance is what the customer still owes.
 * Existing sales were all paid in full at checkout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->timestamp('paid_at')->index();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedBigInteger('balance')->default(0)->index();
        });

        DB::table('payments')->insertUsing(
            ['sale_id', 'user_id', 'amount', 'paid_at', 'created_at', 'updated_at'],
            DB::table('sales')->where('total', '>', 0)->select(['id', 'user_id', 'total', 'created_at', 'created_at', 'created_at']),
        );
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['balance']);
            $table->dropColumn('balance');
        });
        Schema::dropIfExists('payments');
    }
};
