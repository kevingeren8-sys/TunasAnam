<?php

namespace App\Http\Requests;

use App\Enums\CategoryPricing;
use App\Support\Percent;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A category and its pricing rules. Customer discount choices are typed as "40 / 42 / 45" (decimals allowed,
 * e.g. "32,5"); they become basis points.
 */
class CategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('categories', 'name')->ignore($this->route('category'))],
            'pricing' => ['required', Rule::enum(CategoryPricing::class)],
            'customer_discounts' => [
                'nullable', 'string', 'max:100',
                function (string $attribute, mixed $value, Closure $fail) {
                    foreach (self::split($value) as $part) {
                        if (! preg_match(Percent::PATTERN, $part) || Percent::toBasisPoints($part) > 10000) {
                            $fail("Pilihan diskon \"{$part}\" tidak valid. Tulis seperti: 40 / 42 / 45 (boleh koma, mis. 32,5).");

                            return;
                        }
                    }
                },
            ],
            'suggested_markup_pct' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /** @return array{name: string, pricing: string, customer_discounts: list<int>, suggested_markup_pct: ?int} */
    public function categoryData(): array
    {
        $net = $this->validated('pricing') === CategoryPricing::Net->value;
        $discounts = array_values(array_unique(array_map(Percent::toBasisPoints(...), self::split($this->validated('customer_discounts')))));
        sort($discounts);

        return [
            'name' => $this->validated('name'),
            'pricing' => $this->validated('pricing'),
            'customer_discounts' => $net ? [] : $discounts,
            'suggested_markup_pct' => $this->validated('suggested_markup_pct') === null ? null : (int) $this->validated('suggested_markup_pct'),
        ];
    }

    /** @return list<string> */
    private static function split(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\/;\s]+/', (string) $value)), fn ($part) => $part !== ''));
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama kategori',
            'pricing' => 'jenis harga',
            'customer_discounts' => 'pilihan diskon customer',
            'suggested_markup_pct' => 'saran untung',
        ];
    }
}
