<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    use NormalizesRupiah;

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah(['het']);
        $this->merge([
            'sku' => trim((string) $this->input('sku')),
            'min_stock' => blank($this->input('min_stock')) ? null : $this->input('min_stock'),
        ]);
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($this->route('product'))],
            'name' => ['required', 'string', 'max:150'],
            // Once a product has a HET it cannot be cleared again (it is needed to sell).
            'het' => [$this->route('product')->het === null ? 'nullable' : 'required', 'integer', 'min:1', 'max:1000000000000'],
            'min_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ];
    }

    public function attributes(): array
    {
        return ['min_stock' => 'stok minimum', 'category_id' => 'kategori'];
    }
}
