<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoidSaleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'void_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
