<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HandlesDiscountInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    use HandlesDiscountInput;

    protected function prepareForValidation(): void
    {
        $this->normalizeDiscount('default_discount_bp');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('customers', 'name')->ignore($this->route('customer'))],
            'phone' => ['nullable', 'string', 'max:30'],
            'default_discount_bp' => $this->discountRules(required: true),
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return $this->discountMessages('default_discount_bp');
    }

    public function attributes(): array
    {
        return ['default_discount_bp' => 'diskon default'];
    }
}
