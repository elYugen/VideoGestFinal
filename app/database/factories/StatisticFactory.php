<?php

namespace Database\Factories;

use App\Models\Publication;
use App\Models\Statistic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Statistic>
 */
class StatisticFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'publication_id' => Publication::factory(),
            'measured_at' => now(),
            'views' => fake()->numberBetween(100, 50000),
            'likes' => fake()->numberBetween(0, 3000),
            'comments' => fake()->numberBetween(0, 300),
            'shares' => fake()->numberBetween(0, 200),
        ];
    }
}
