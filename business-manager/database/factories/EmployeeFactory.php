<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    private static int $empCounter = 0;

    public function definition(): array
    {
        self::$empCounter++;
        $salaryType = fake()->randomElement(['daily', 'weekly', 'monthly']);

        return [
            'id' => fake()->uuid(),
            'employee_code' => 'EMP-' . str_pad(self::$empCounter, 3, '0', STR_PAD_LEFT),
            'name' => fake()->name('male'),
            'mobile' => fake()->numerify('9#########'),
            'address' => fake()->address(),
            'role' => fake()->randomElement(['electrician', 'plumber', 'helper', 'supervisor', 'foreman', 'technician']),
            'salary_type' => $salaryType,
            'daily_rate' => $salaryType === 'daily' ? fake()->numberBetween(60000, 150000) : 0,
            'weekly_rate' => $salaryType === 'weekly' ? fake()->numberBetween(400000, 900000) : 0,
            'monthly_salary' => $salaryType === 'monthly' ? fake()->numberBetween(1500000, 4000000) : 0,
            'joining_date' => fake()->dateTimeBetween('-2 years', '-1 month'),
            'status' => fake()->randomElement(['active', 'active', 'active', 'inactive']),
            'notes' => fake()->optional(0.2)->sentence(),
        ];
    }
}
