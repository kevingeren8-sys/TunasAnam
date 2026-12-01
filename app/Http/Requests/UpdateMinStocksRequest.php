<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * "Atur stok minimum": min_stock[product id] for the products on the page; empty = not watched.
 */
class UpdateMinStocksRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'min_stock' => collect($this->input('min_stock', []))
                ->map(fn ($value) => is_string($value) && trim($value) === '' ? null : $value)
                ->all(),
        ]);
    }

    public function rules(): array
    {
        return [
            'min_stock' => ['required', 'array', 'max:200'],
            'min_stock.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /** @return array<int, ?int> */
    public function minimums(): array
    {
        return collect($this->validated('min_stock'))
            ->mapWithKeys(fn ($value, $id) => [(int) $id => $value === null ? null : (int) $value])
            ->all();
    }

    public function messages(): array
    {
        return [
            'min_stock.*.integer' => 'Stok minimum harus angka bulat (boleh dikosongkan).',
            'min_stock.*.min' => 'Stok minimum tidak boleh minus.',
        ];
    }
}
