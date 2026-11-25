<?php

namespace App\Http\Requests\Concerns;

trait NormalizesRupiah
{
    /**
     * Accepts "15.000", "15,000" or "Rp 15.000" and turns it into "15000".
     *
     * @param  list<string>  $fields
     */
    protected function normalizeRupiah(array $fields): void
    {
        $normalized = [];

        foreach ($fields as $field) {
            $value = $this->input($field);

            if (is_string($value) && $value !== '') {
                $normalized[$field] = preg_replace('/[^\d-]/', '', $value);
            }
        }

        $this->merge($normalized);
    }
}
