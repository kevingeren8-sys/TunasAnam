<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Selling discounts may have decimals (37,5%), so every discount column becomes integer
 * basis points (3750). Existing whole-percent values are multiplied by 100.
 */
return new class extends Migration
{
    /** @var list<array{string, string, string, bool}> [table, old column, new column, nullable] */
    private const COLUMNS = [
        ['products', 'general_discount', 'general_discount_bp', false],
        ['customers', 'default_discount', 'default_discount_bp', false],
        ['customer_prices', 'discount_percent', 'discount_bp', true],
        ['sale_items', 'discount_percent', 'discount_bp', true],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as [$table, $old, $new, $nullable]) {
            Schema::table($table, function (Blueprint $blueprint) use ($old, $new) {
                $blueprint->unsignedSmallInteger($new)->nullable()->after($old);
            });

            DB::table($table)->update([$new => DB::raw("{$old} * 100")]);

            Schema::table($table, function (Blueprint $blueprint) use ($old, $new, $nullable) {
                $blueprint->dropColumn($old);
                if (! $nullable) {
                    $blueprint->unsignedSmallInteger($new)->default(0)->nullable(false)->change();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as [$table, $old, $new, $nullable]) {
            Schema::table($table, function (Blueprint $blueprint) use ($old, $new) {
                $blueprint->unsignedTinyInteger($old)->nullable()->after($new);
            });

            DB::table($table)->update([$old => DB::raw("{$new} / 100")]);

            Schema::table($table, function (Blueprint $blueprint) use ($new) {
                $blueprint->dropColumn($new);
            });
        }
    }
};
