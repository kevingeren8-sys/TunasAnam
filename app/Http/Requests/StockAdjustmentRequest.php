<?php

namespace App\Http\Requests;

use App\Enums\AdjustmentReason;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends FormRequest
{
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'quantity' => [
                'required', 'integer', 'not_in:0', 'min:'.(-$product->stock), 'max:1000000',
                // A positive adjustment is valued at the latest batch cost, so the product needs a Barang Masuk first.
                function (string $attribute, mixed $value, Closure $fail) use ($product) {
                    if ((int) $value > 0 && ! $product->stockBatches()->valid()->exists()) {
                        $fail('Produk ini belum pernah masuk lewat Barang Masuk, jadi belum ada modalnya. Tambah stok lewat Barang Masuk.');
                    }
                },
            ],
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.not_in' => 'Jumlah penyesuaian tidak boleh 0.',
            'quantity.min' => 'Stok tidak boleh menjadi minus. Pengurangan maksimal sebesar stok saat ini.',
        ];
    }
}
