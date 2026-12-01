<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\DB;

/**
 * Saves a customer together with their discount per category.
 */
class CustomerService
{
    /**
     * @param  array{name: string, phone?: ?string, address?: ?string, notes?: ?string}  $data
     * @param  array<int, ?int>  $discounts  [category id => basis points, or null to remove the discount]
     */
    public function save(?Customer $customer, array $data, array $discounts): Customer
    {
        return DB::transaction(function () use ($customer, $data, $discounts) {
            $customer ??= new Customer;
            $customer->fill($data)->save();

            foreach ($discounts as $categoryId => $discount) {
                if ($discount === null) {
                    $customer->categoryDiscounts()->where('category_id', $categoryId)->delete();
                } else {
                    $customer->categoryDiscounts()->updateOrCreate(['category_id' => $categoryId], ['discount_bp' => $discount]);
                }
            }

            return $customer->load('categoryDiscounts.category');
        });
    }
}
