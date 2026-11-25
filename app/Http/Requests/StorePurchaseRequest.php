<?php

namespace App\Http\Requests;

use App\Enums\TaxMode;
use App\Support\Percent;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $digits = fn ($value) => is_string($value) && $value !== '' ? preg_replace('/[^\d]/', '', $value) : $value;
        $blankToNull = fn ($value) => is_string($value) && trim($value) === '' ? null : $value;

        // Rows left completely empty in the form are ignored.
        $items = collect($this->input('items', []))
            ->filter(fn ($row) => is_array($row) && filled($row['product_id'] ?? null))
            ->map(fn (array $row) => [
                ...$row,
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
        ]);
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'invoice_number' => [
                'required', 'string', 'max:100',
                Rule::unique('purchases', 'invoice_number')->where('supplier_id', $this->input('supplier_id')),
            ],
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'tax_invoice_number' => ['nullable', 'string', 'max:100'],
            'tax_mode' => ['required', Rule::enum(TaxMode::class)],
            'tax_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.het' => ['nullable', 'required_with:items.*.supplier_discount', 'integer', 'min:1', 'max:1000000000000'],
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

    /**
     * Validated data in the shape PurchaseService expects (discounts as basis points).
     *
     * @return array<string, mixed>
     */
    public function purchaseData(): array
    {
        $data = $this->validated();

        $data['items'] = array_map(fn (array $row) => [
            'product_id' => (int) $row['product_id'],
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
        ];
    }
}
