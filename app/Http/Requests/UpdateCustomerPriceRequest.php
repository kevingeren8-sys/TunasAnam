<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomerPriceRequest extends FormRequest
{
    use NormalizesRupiah;

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah(['unit_price']);
    }

    public function rules(): array
    {
        return [
            'unit_price' => ['required', 'integer', 'min:0', 'max:1000000000000'],
        ];
    }
}
