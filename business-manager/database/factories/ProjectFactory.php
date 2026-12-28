<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    private static int $projectCounter = 0;

    public function definition(): array
    {
        self::$projectCounter++;
        $startDate = fake()->dateTimeBetween('-6 months', 'now');
        $contractAmount = fake()->numberBetween(5000000, 50000000);

        return [
            'id' => fake()->uuid(),
            'project_code' => 'PRJ-' . str_pad(self::$projectCounter, 3, '0', STR_PAD_LEFT),
            'project_name' => fake()->randomElement([
                'Electrical Wiring', 'Plumbing Installation', 'Full House Wiring',
                'Bathroom Plumbing', 'Office Electrical', 'Building Plumbing',
                'Maintenance Contract', 'Rewiring Project', 'Water Supply',
                'Electrical Panel', 'Drainage System', 'AC Wiring',
            ]) . ' - ' . fake()->buildingNumber(),
            'work_type' => fake()->randomElement(['electrical', 'plumbing', 'both', 'maintenance', 'other']),
            'project_type' => fake()->randomElement(['contract', 'point_wise', 'mixed']),
            'description' => fake()->optional(0.6)->paragraph(),
            'start_date' => $startDate,
            'expected_completion_date' => fake()->dateTimeBetween($startDate, '+6 months'),
            'actual_completion_date' => null,
            'contract_amount' => $contractAmount,
            'estimated_budget' => (int) ($contractAmount * fake()->randomFloat(2, 0.6, 0.85)),
            'status' => fake()->randomElement(['planning', 'in_progress', 'in_progress', 'in_progress', 'on_hold', 'completed']),
            'progress_percentage' => fake()->randomFloat(2, 0, 100),
            'notes' => fake()->optional(0.2)->sentence(),
        ];
    }
}
