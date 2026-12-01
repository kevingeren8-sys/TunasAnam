<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Database\Seeder;

/**
 * Sample motorcycle spare parts, customers, suppliers and purchase invoices for trying the app out.
 * Run with: php artisan db:seed --class=SampleSparepartSeeder
 * Existing SKUs, suppliers and invoices are skipped, so running it twice is safe.
 */
class SampleSparepartSeeder extends Seeder
{
    /** @var list<array{string, string, int, int, string}> [sku, name, HET (net price for oli/aki), general discount in basis points, category] */
    private const PRODUCTS = [
        ['06455-K59-A71', 'Kampas Rem Depan Beat/Vario', 76000, 2500, 'Aftermarket'],
        ['06430-KVB-T01', 'Kampas Rem Belakang Vario', 70000, 2500, 'Aftermarket'],
        ['08232-M99-K0LN0', 'Oli MPX-1 0.8L', 58000, 0, 'Oli'],
        ['08233-2MB-K0LN0', 'Oli MPX-2 0.8L', 56000, 0, 'Oli'],
        ['31916-KRM-841', 'Busi NGK CPR9EA-9', 33000, 3000, 'Aftermarket'],
        ['17210-K44-V00', 'Filter Udara Beat FI', 90000, 0, 'Genuine'],
        ['23100-K36-J01', 'V-Belt Vario 125', 215000, 0, 'Genuine'],
        ['22535-GGC-900', 'Roller Set Vario', 98000, 3000, 'Aftermarket'],
        ['06401-KWN-900', 'Rantai Set Supra X 125', 420000, 3500, 'Aftermarket'],
        ['33450-KVB-901', 'Lampu Sein Depan Vario', 48000, 0, 'Aftermarket'],
        ['91001-KZR-601', 'Bearing Roda Depan 6301', 43000, 2500, 'Aftermarket'],
        ['44711-KVB-901', 'Ban Luar 80/90-14 Tubeless', 350000, 1500, 'Ban'],
        ['31500-K59-A11', 'Aki GTZ5S Kering', 265000, 0, 'Aki'],
        ['53165-KVB-900', 'Grip Handle Set', 37000, 0, 'Aftermarket'],
        ['0001-SEAL-FORK', 'Seal Shock Depan', 52000, 0, 'Aftermarket'],
    ];

    /** @var list<array{string, string, array<string, int>}> [name, phone, discount per category in basis points] */
    private const CUSTOMERS = [
        ['Bengkel Jaya Motor', '081300000001', ['Aftermarket' => 4000, 'Genuine' => 1000, 'Ban' => 2500]],
        ['Toko Sinar Part', '081300000002', ['Aftermarket' => 4500, 'Genuine' => 1500, 'Ban' => 3000]],
    ];

    private const SUPPLIERS = [
        ['CV Sumber Jaya Motor', '081234500001'],
        ['UD Maju Parts', '081234500002'],
        ['PT Mitra Sparepart Nusantara', '081234500003'],
    ];

    /**
     * [supplier index, invoice number, days ago, tax mode, tax invoice number, lines [sku, qty, unit price]]
     * Kampas rem depan and oli MPX-1 come from two suppliers at different prices, to show FIFO cost.
     */
    private const INVOICES = [
        [0, 'SJM/2611/001', 20, 'exclusive', '010.000-26.10000001', [
            ['06455-K59-A71', 20, 38000], ['06430-KVB-T01', 15, 35000], ['08232-M99-K0LN0', 24, 44000],
            ['08233-2MB-K0LN0', 24, 42500], ['31916-KRM-841', 50, 16500],
        ]],
        [1, 'MP-25-1187', 12, 'none', null, [
            ['17210-K44-V00', 10, 45000], ['22535-GGC-900', 12, 49000], ['33450-KVB-901', 10, 24000],
            ['53165-KVB-900', 15, 18500], ['0001-SEAL-FORK', 20, 26000],
        ]],
        [2, 'MSN-INV-00452', 5, 'inclusive', '010.000-26.20000077', [
            ['23100-K36-J01', 8, 118000], ['06401-KWN-900', 5, 233000], ['91001-KZR-601', 20, 23500],
            ['44711-KVB-901', 6, 193000], ['31500-K59-A11', 6, 222000],
            ['06455-K59-A71', 10, 41625], ['08232-M99-K0LN0', 12, 47730],
        ]],
    ];

    public function run(PurchaseService $purchases): void
    {
        $admin = User::where('role', Role::Admin)->orderBy('id')->first();

        if (! $admin) {
            $this->command->error('Belum ada admin. Jalankan dulu: php artisan app:create-admin');

            return;
        }

        $categories = Category::pluck('id', 'name');

        foreach (self::PRODUCTS as [$sku, $name, $het, $discount, $category]) {
            Product::firstOrCreate(['sku' => $sku], [
                'name' => $name, 'het' => $het, 'general_discount_bp' => $discount, 'category_id' => $categories[$category],
            ]);
        }

        foreach (self::CUSTOMERS as [$name, $phone, $discounts]) {
            $customer = Customer::firstOrCreate(['name' => $name], ['phone' => $phone]);
            foreach ($discounts as $category => $discount) {
                $customer->categoryDiscounts()->firstOrCreate(['category_id' => $categories[$category]], ['discount_bp' => $discount]);
            }
        }

        $suppliers = collect(self::SUPPLIERS)->map(fn (array $s) => Supplier::firstOrCreate(
            ['name' => $s[0]],
            ['phone' => $s[1]],
        ));

        $created = 0;

        foreach (self::INVOICES as [$supplierIndex, $invoice, $daysAgo, $mode, $taxInvoice, $lines]) {
            $supplier = $suppliers[$supplierIndex];

            if (Purchase::where('supplier_id', $supplier->id)->where('invoice_number', $invoice)->exists()) {
                continue;
            }

            $productIds = Product::whereIn('sku', array_column($lines, 0))->pluck('id', 'sku');

            $purchases->create([
                'supplier_id' => $supplier->id,
                'invoice_number' => $invoice,
                'invoice_date' => now()->subDays($daysAgo)->toDateString(),
                'tax_invoice_number' => $taxInvoice,
                'tax_mode' => $mode,
                'items' => array_map(fn (array $line) => [
                    'product_id' => $productIds[$line[0]],
                    'quantity' => $line[1],
                    'unit_price' => $line[2],
                ], $lines),
            ], $admin);

            $created++;
        }

        $this->command->info(count(self::PRODUCTS).' sparepart contoh siap, '.$created.' faktur barang masuk ditambahkan.');
    }
}
