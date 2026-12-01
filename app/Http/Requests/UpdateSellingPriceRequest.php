<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HandlesDiscountInput;
use App\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * General (walk-in) price of a product: its pricelist (HET), HET − a discount, or HET − a fixed Rupiah cut.
 */
class UpdateSellingPriceRequest extends FormRequest
{
    use HandlesDiscountInput, NormalizesRupiah;

    protected function prepareForValidation(): void
    {
        $this->normalizeDiscount('general_discount_bp');
        $this->normalizeRupiah(['general_price_cut']);
    }

    public function rules(): array
    {
        $het = $this->route('product')->het;

        return [
            'mode' => ['required', Rule::in(['list', 'discount', 'cut'])],
            'general_discount_bp' => ['exclude_unless:mode,discount', ...$this->discountRules(required: true)],
            'general_price_cut' => ['exclude_unless:mode,cut', 'required', 'integer', 'min:1', $het ? 'lt:'.$het : 'max:1000000000000'],
        ];
    }

    /** @return array{general_discount_bp: int, general_price_cut: ?int} */
    public function priceData(): array
    {
        return match ($this->validated('mode')) {
            'list' => ['general_discount_bp' => 0, 'general_price_cut' => null],
            'discount' => ['general_discount_bp' => (int) $this->validated('general_discount_bp'), 'general_price_cut' => null],
            'cut' => ['general_discount_bp' => 0, 'general_price_cut' => (int) $this->validated('general_price_cut')],
        };
    }

    public function messages(): array
    {
        return [
            ...$this->discountMessages('general_discount_bp'),
            'general_price_cut.lt' => 'Potongan harus lebih kecil dari HET.',
        ];
    }

    public function attributes(): array
    {
        return ['general_discount_bp' => 'diskon umum', 'general_price_cut' => 'potongan'];
    }
}
