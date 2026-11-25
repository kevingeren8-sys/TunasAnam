<?php

namespace Database\Factories;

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
            'default_discount_bp' => 4000,
        ];
    }
}
