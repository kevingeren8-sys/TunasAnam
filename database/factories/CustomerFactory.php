<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Bengkel '.fake()->unique()->lastName(),
            'phone' => fake()->numerify('08##########'),
        ];
    }

    /** Gives the customer a discount (basis points) for a category, Aftermarket by default. */
    public function withDiscount(int $discountBp, string $category = 'Aftermarket'): static
    {
        return $this->afterCreating(fn (Customer $customer) => $customer->categoryDiscounts()->create([
            'category_id' => Category::where('name', $category)->value('id'),
            'discount_bp' => $discountBp,
        ]));
    }
}
