<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HandlesDiscountInput;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * A customer with a discount per category ("discount_{category id}", empty = no discount, general price).
 * Net categories (oli, aki) have no customer discount.
 */
class CustomerRequest extends FormRequest
{
    use HandlesDiscountInput;

    /** @var Collection<int, Category>|null */
    private ?Collection $categories = null;

    /** @return Collection<int, Category> categories priced from the HET */
    private function discountCategories(): Collection
    {
        return $this->categories ??= Category::ordered()->get()->reject->isNet()->values();
    }

    protected function prepareForValidation(): void
    {
        foreach ($this->discountCategories() as $category) {
            $this->normalizeDiscount('discount_'.$category->id);
        }
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150', Rule::unique('customers', 'name')->ignore($this->route('customer'))],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];

        foreach ($this->discountCategories() as $category) {
            $rules['discount_'.$category->id] = $this->discountRules();
        }

        return $rules;
    }

    /** @return array{name: string, phone: ?string, address: ?string, notes: ?string} */
    public function customerData(): array
    {
        return $this->safe()->only(['name', 'phone', 'address', 'notes']);
    }

    /** @return array<int, ?int> [category id => discount in basis points, or null for none] */
    public function discounts(): array
    {
        return $this->discountCategories()->mapWithKeys(fn (Category $category) => [
            $category->id => $this->validated('discount_'.$category->id) === null ? null : (int) $this->validated('discount_'.$category->id),
        ])->all();
    }

    public function messages(): array
    {
        return $this->discountCategories()
            ->flatMap(fn (Category $category) => $this->discountMessages('discount_'.$category->id))
            ->all();
    }

    public function attributes(): array
    {
        return $this->discountCategories()
            ->mapWithKeys(fn (Category $category) => ['discount_'.$category->id => 'diskon '.$category->name])
            ->all();
    }
}
