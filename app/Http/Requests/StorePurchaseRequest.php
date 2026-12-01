<?php

namespace App\Http\Requests;

use App\Enums\TaxMode;
use App\Models\Product;
use App\Support\Percent;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePurchaseRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $digits = fn ($value) => is_string($value) && $value !== '' ? preg_replace('/[^\d]/', '', $value) : $value;
        $blankToNull = fn ($value) => is_string($value) && trim($value) === '' ? null : $value;

        // Rows left completely empty in the form are ignored. A row is either an existing product
        // (product_id) or a new one (new = 1 with new_sku + new_name).
        $items = collect($this->input('items', []))
            ->filter(fn ($row) => is_array($row) && (($row['new'] ?? '0') === '1'
                ? filled($row['new_sku'] ?? null) || filled($row['new_name'] ?? null)
                : filled($row['product_id'] ?? null)))
            ->map(fn (array $row) => [
                ...$row,
                'new' => ($row['new'] ?? '0') === '1',
                'new_sku' => is_string($row['new_sku'] ?? null) ? trim($row['new_sku']) : null,
                'het' => $blankToNull($digits($row['het'] ?? null)),
                'supplier_discount' => $blankToNull(is_string($row['supplier_discount'] ?? null) ? trim($row['supplier_discount']) : null),
                'unit_price' => $blankToNull($digits($row['unit_price'] ?? null)),
            ])
            ->values()
            ->all();

        $this->merge([
            'items' => $items,
            'tax_amount' => $digits($this->input('tax_amount')),
            'invoice_number' => trim((string) $this->input('invoice_number')),
            'payment_type' => $this->input('payment_type', 'paid'),
            'paid_now' => $blankToNull($digits($this->input('paid_now'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'invoice_number' => [
                'required', 'string', 'max:100',
                Rule::unique('purchases', 'invoice_number')->where('supplier_id', $this->input('supplier_id'))->whereNull('cancelled_at'),
            ],
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'tax_invoice_number' => ['nullable', 'string', 'max:100'],
            'tax_mode' => ['required', Rule::enum(TaxMode::class)],
            'tax_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'notes' => ['nullable', 'string', 'max:255'],
            'payment_type' => ['required', Rule::in(['paid', 'credit'])],
            'paid_now' => ['exclude_unless:payment_type,credit', 'nullable', 'integer', 'min:0', 'max:1000000000000'],
            'due_date' => ['exclude_unless:payment_type,credit', 'required', 'date', 'after_or_equal:invoice_date'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.new' => ['boolean'],
            'items.*.product_id' => ['exclude_if:items.*.new,true', 'required', 'integer', 'exists:products,id'],
            'items.*.new_sku' => [
                'exclude_unless:items.*.new,true', 'bail', 'required', 'string', 'max:50', 'distinct:ignore_case',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (Product::whereRaw('LOWER(sku) = ?', [mb_strtolower($value)])->exists()) {
                        $fail('Baris '.((int) explode('.', $attribute)[1] + 1).': SKU '.$value.' sudah ada. Pilih produknya lewat "Pilih produk yang sudah ada".');
                    }
                },
            ],
            'items.*.new_name' => ['exclude_unless:items.*.new,true', 'required', 'string', 'max:150'],
            'items.*.new_category_id' => ['exclude_unless:items.*.new,true', 'required', 'integer', 'exists:categories,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.het' => ['nullable', 'required_with:items.*.supplier_discount', 'required_if:items.*.new,true', 'integer', 'min:1', 'max:1000000000000'],
            'items.*.supplier_discount' => [
                'bail', 'nullable', 'string', 'regex:'.Percent::PATTERN,
                function (string $attribute, mixed $value, Closure $fail) {
                    if (Percent::toBasisPoints($value) > 10000) {
                        $fail('Diskon supplier maksimal 100%.');
                    }
                },
            ],
            'items.*.unit_price' => ['nullable', 'required_without:items.*.supplier_discount', 'integer', 'min:0', 'max:1000000000000'],
        ];
    }

    /** A product that has no HET yet gets it from this invoice, so the HET is required on its line. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $items = $this->input('items', []);
            $withoutHet = Product::whereIn('id', collect($items)->where('new', false)->pluck('product_id')->filter()->all())
                ->whereNull('het')
                ->pluck('name', 'id');

            foreach ($items as $index => $row) {
                if (! $row['new'] && isset($withoutHet[$row['product_id'] ?? null]) && blank($row['het'])) {
                    $validator->errors()->add("items.{$index}.het", 'HET baris '.($index + 1).' wajib diisi: '.$withoutHet[$row['product_id']].' belum punya HET.');
                }
            }
        }];
    }

    /**
     * Validated data in the shape PurchaseService expects (discounts as basis points).
     *
     * @return array<string, mixed>
     */
    public function purchaseData(): array
    {
        $data = $this->validated();

        $data['items'] = array_map(fn (array $row) => [
            'product_id' => $row['new'] ? null : (int) $row['product_id'],
            'new_product' => $row['new'] ? ['sku' => $row['new_sku'], 'name' => trim($row['new_name']), 'category_id' => (int) $row['new_category_id']] : null,
            'quantity' => (int) $row['quantity'],
            'het' => isset($row['het']) ? (int) $row['het'] : null,
            'supplier_discount_bp' => isset($row['supplier_discount']) ? Percent::toBasisPoints($row['supplier_discount']) : null,
            'unit_price' => isset($row['unit_price']) ? (int) $row['unit_price'] : null,
        ], $data['items']);

        return $data;
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Isi minimal satu barang.',
            'invoice_number.unique' => 'No. faktur ini sudah pernah diinput untuk supplier tersebut.',
            'items.*.product_id.required' => 'Baris :position: pilih barang, atau klik "+ Produk baru".',
            'items.*.new_sku.required' => 'Baris :position: SKU produk baru wajib diisi.',
            'items.*.new_sku.distinct' => 'Baris :position: SKU produk baru dobel di faktur ini.',
            'items.*.new_name.required' => 'Baris :position: nama produk baru wajib diisi.',
            'items.*.new_category_id.required' => 'Baris :position: pilih kategori produk baru.',
            'items.*.het.required_if' => 'HET baris :position wajib diisi untuk produk baru.',
            'items.*.quantity.required' => 'Qty baris :position wajib diisi.',
            'items.*.quantity.min' => 'Qty baris :position minimal 1.',
            'items.*.het.required_with' => 'HET baris :position wajib diisi jika memakai diskon supplier.',
            'items.*.supplier_discount.regex' => 'Diskon baris :position harus angka, maksimal 2 angka di belakang koma (mis. 32,5).',
            'items.*.unit_price.required_without' => 'Baris :position: isi harga satuan, atau HET + diskon supplier.',
        ];
    }

    public function attributes(): array
    {
        return [
            'supplier_id' => 'supplier',
            'invoice_number' => 'no. faktur',
            'invoice_date' => 'tanggal faktur',
            'tax_amount' => 'nilai PPN',
            'paid_now' => 'dibayar sekarang',
            'due_date' => 'jatuh tempo',
        ];
    }
}
