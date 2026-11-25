<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    use NormalizesRupiah;

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah(['paid']);
    }

    public function rules(): array
    {
        return [
            'paid' => ['required', 'integer', 'min:0', 'max:1000000000000'],
        ];
    }

    public function attributes(): array
    {
        return ['paid' => 'uang dibayar'];
    }
}
