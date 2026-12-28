<?php

namespace Database\Factories;

use App\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Building>
 */
class BuildingFactory extends Factory
{
    protected $model = Building::class;

    public function definition(): array
    {
        return [
            'id' => fake()->uuid(),
            'building_name' => fake()->randomElement(['Villa', 'Apartment', 'Office', 'House', 'Complex']) . ' ' . fake()->buildingNumber(),
            'building_type' => fake()->randomElement(['residential', 'commercial', 'villa', 'apartment', 'office']),
            'address' => fake()->address(),
            'location' => fake()->optional(0.5)->city(),
            'description' => fake()->optional(0.3)->sentence(),
            'status' => 'active',
        ];
    }
}
