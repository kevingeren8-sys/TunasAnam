<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->unsignedBigInteger('het')->nullable()->after('quantity');
            // Supplier discount off HET in basis points: 3250 = 32,5%.
            $table->unsignedSmallInteger('supplier_discount_bp')->nullable()->after('het');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['het', 'supplier_discount_bp']);
        });
    }
};
