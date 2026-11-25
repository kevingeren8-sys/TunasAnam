<?php

namespace App\Http\Requests;

use App\Enums\AdjustmentReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends FormRequest
{
    public function rules(): array
    {
        $currentStock = $this->route('product')->stock;

        return [
            'quantity' => ['required', 'integer', 'not_in:0', 'min:'.(-$currentStock), 'max:1000000'],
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
