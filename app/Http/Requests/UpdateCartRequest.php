<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HandlesDiscountInput;
use App\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCartRequest extends FormRequest
{
    use HandlesDiscountInput, NormalizesRupiah;

    /**
     * Selling prices are set by the admin: only an admin may pick a discount or type a price at the till.
     * A cashier only changes quantities.
     */
    public function authorize(): bool
    {
        return $this->user()->isAdmin() || (blank($this->input('price')) && blank($this->input('discount')));
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah(['price']);
        $this->normalizeDiscount('discount');
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:0', 'max:10000'],
            'discount' => $this->discountRules(),
            'price' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
        ];
    }

    public function messages(): array
    {
        return $this->discountMessages('discount');
    }
}
