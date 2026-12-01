<?php

namespace Database\Factories;

use App\Models\AccountDailyMetric;
use App\Models\SocialAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountDailyMetric>
 */
class AccountDailyMetricFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'social_account_id' => SocialAccount::factory(),
            'date' => today(),
            'views' => fake()->numberBetween(0, 20000),
        ];
    }
}
