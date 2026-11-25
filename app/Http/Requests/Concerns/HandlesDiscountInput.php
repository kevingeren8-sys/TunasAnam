<?php

namespace App\Http\Requests\Concerns;

use App\Support\Percent;

/**
 * Works with <x-discount-select>: the select sends basis points, "" (automatic) or "custom";
 * for "custom" the typed percentage ("37,5") comes in "{field}_custom" and becomes basis points.
 */
trait HandlesDiscountInput
{
    protected function normalizeDiscount(string $field): void
    {
        $value = $this->input($field);

        if ($value === 'custom') {
            $typed = trim((string) $this->input($field.'_custom'));
            $value = preg_match(Percent::PATTERN, $typed) ? Percent::toBasisPoints($typed) : 'invalid';
        }

        $this->merge([$field => $value === '' ? null : $value]);
    }

    /** @return list<string> */
    protected function discountRules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'integer', 'min:0', 'max:10000'];
    }

    /** @return array<string, string> */
    protected function discountMessages(string $field): array
    {
        return [
            "{$field}.integer" => 'Diskon harus angka 0–100, maksimal 2 angka di belakang koma (mis. 37,5).',
            "{$field}.max" => 'Diskon maksimal 100%.',
        ];
    }
}
