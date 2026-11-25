<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    use NormalizesRupiah;

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah(['het', 'initial_cost']);
        $this->merge(['sku' => trim((string) $this->input('sku'))]);
    }

    public function messages(): array
    {
        return ['initial_cost.required' => 'Modal per unit wajib diisi jika ada stok awal.'];
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:150'],
            'het' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'initial_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'initial_cost' => [Rule::requiredIf(fn () => (int) $this->input('initial_stock') > 0), 'nullable', 'integer', 'min:0', 'max:1000000000000'],
        ];
    }
}
