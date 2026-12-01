<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Product categories, each with its own way of pricing (HET − discount, or one net price), the discount choices
 * offered to customers, the starting general discount for new products and an optional suggested markup for the
 * shop's own pricelist. A customer's discount is now per category; the old single default discount becomes the
 * customer's Aftermarket discount. Existing products become Aftermarket.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('pricing');
            $table->json('customer_discounts');
            $table->unsignedInteger('general_discount_bp')->default(0);
            $table->unsignedInteger('suggested_markup_pct')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        $now = now();
        $categories = [
            ['Aftermarket', 'het_discount', [4000, 4200, 4500], 0, 100],
            ['Genuine', 'het_discount', [1000, 1500, 1700], 0, null],
            ['Ban', 'het_discount', [2500, 3000], 1500, null],
            ['Oli', 'net', [], 0, null],
            ['Aki', 'net', [], 0, null],
        ];
        foreach ($categories as $position => [$name, $pricing, $discounts, $general, $markup]) {
            DB::table('categories')->insert([
                'name' => $name,
                'pricing' => $pricing,
                'customer_discounts' => json_encode($discounts),
                'general_discount_bp' => $general,
                'suggested_markup_pct' => $markup,
                'position' => $position + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $aftermarket = DB::table('categories')->where('name', 'Aftermarket')->value('id');

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('general_price_cut')->nullable();
        });
        DB::table('products')->update(['category_id' => $aftermarket]);
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable(false)->change();
        });

        Schema::create('customer_category_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('discount_bp');
            $table->timestamps();

            $table->unique(['customer_id', 'category_id']);
        });

        DB::table('customer_category_discounts')->insertUsing(
            ['customer_id', 'category_id', 'discount_bp', 'created_at', 'updated_at'],
            DB::table('customers')->selectRaw('id, ?, default_discount_bp, ?, ?', [$aftermarket, $now, $now]),
        );

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('default_discount_bp');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedInteger('default_discount_bp')->default(4000);
        });
        $aftermarket = DB::table('categories')->where('name', 'Aftermarket')->value('id');
        foreach (DB::table('customer_category_discounts')->where('category_id', $aftermarket)->get() as $row) {
            DB::table('customers')->where('id', $row->customer_id)->update(['default_discount_bp' => $row->discount_bp]);
        }

        Schema::dropIfExists('customer_category_discounts');
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn('general_price_cut');
        });
        Schema::dropIfExists('categories');
    }
};
