<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('price', 'het');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedTinyInteger('general_discount')->default(0)->after('het');
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('phone', 30)->nullable();
            $table->unsignedTinyInteger('default_discount');
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Last price a customer paid per product. It is only reused while the product's HET is unchanged.
        Schema::create('customer_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('het');
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['customer_id', 'product_id']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('user_id')->constrained()->restrictOnDelete();
            $table->boolean('rounded')->default(false)->after('total');
            $table->unsignedBigInteger('dpp')->default(0)->after('rounded');
            $table->unsignedBigInteger('tax_amount')->default(0)->after('dpp');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->unsignedBigInteger('het')->default(0)->after('product_name');
            $table->unsignedTinyInteger('discount_percent')->nullable()->after('het');
            $table->string('price_source')->default('general')->after('discount_percent');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn(['het', 'discount_percent', 'price_source']);
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn(['rounded', 'dpp', 'tax_amount']);
        });
        Schema::dropIfExists('customer_prices');
        Schema::dropIfExists('customers');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('general_discount');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('het', 'price');
        });
    }
};
