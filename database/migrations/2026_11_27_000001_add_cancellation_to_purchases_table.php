<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A Barang Masuk invoice can be cancelled while none of its stock has been used, then entered again.
 * Supplier + invoice number stays unique among invoices that are not cancelled.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('cancel_reason')->nullable();
            $table->dropUnique(['supplier_id', 'invoice_number']);
        });

        DB::statement('CREATE UNIQUE INDEX purchases_active_invoice_unique ON purchases (supplier_id, invoice_number) WHERE cancelled_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX purchases_active_invoice_unique');

        Schema::table('purchases', function (Blueprint $table) {
            $table->unique(['supplier_id', 'invoice_number']);
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['cancelled_at', 'cancel_reason']);
        });
    }
};
