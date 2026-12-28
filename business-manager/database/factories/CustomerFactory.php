<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'id' => fake()->uuid(),
            'name' => fake()->name(),
            'mobile' => fake()->numerify('9#########'),
            'alternate_mobile' => fake()->optional(0.3)->numerify('9#########'),
            'whatsapp_number' => fake()->optional(0.5)->numerify('9#########'),
            'email' => fake()->optional(0.4)->safeEmail(),
            'address' => fake()->address(),
            'location' => fake()->optional(0.3)->city(),
            'notes' => fake()->optional(0.2)->sentence(),
            'status' => fake()->randomElement(['active', 'active', 'active', 'inactive']),
        ];
    }
}
