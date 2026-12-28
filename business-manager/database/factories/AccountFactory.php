<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        $balance = fake()->numberBetween(1000000, 50000000);

        return [
            'id' => fake()->uuid(),
            'account_name' => fake()->randomElement(['Cash', 'SBI Bank', 'HDFC Bank', 'Google Pay', 'PhonePe']),
            'account_type' => fake()->randomElement(['cash', 'bank', 'upi']),
            'opening_balance' => $balance,
            'current_balance' => $balance,
            'is_active' => true,
        ];
    }
}
