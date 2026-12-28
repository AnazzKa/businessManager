<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        return [
            'id' => fake()->uuid(),
            'supplier_name' => fake()->company() . ' ' . fake()->randomElement(['Electricals', 'Plumbing', 'Hardware', 'Supplies', 'Trading']),
            'mobile' => fake()->numerify('9#########'),
            'address' => fake()->address(),
            'email' => fake()->optional(0.3)->companyEmail(),
            'notes' => fake()->optional(0.2)->sentence(),
            'status' => 'active',
        ];
    }
}
