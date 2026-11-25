<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetCartCustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
        ];
    }
}
