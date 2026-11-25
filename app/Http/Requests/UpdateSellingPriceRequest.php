<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HandlesDiscountInput;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSellingPriceRequest extends FormRequest
{
    use HandlesDiscountInput;

    protected function prepareForValidation(): void
    {
        $this->normalizeDiscount('general_discount_bp');
    }

    public function rules(): array
    {
        return ['general_discount_bp' => $this->discountRules(required: true)];
    }

    public function messages(): array
    {
        return $this->discountMessages('general_discount_bp');
    }

    public function attributes(): array
    {
        return ['general_discount_bp' => 'diskon umum'];
    }
}
