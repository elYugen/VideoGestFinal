<?php

namespace Database\Factories;

use App\Models\AccountSnapshot;
use App\Models\SocialAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountSnapshot>
 */
class AccountSnapshotFactory extends Factory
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
            'captured_at' => now(),
            'followers_count' => fake()->numberBetween(100, 100000),
        ];
    }
}
