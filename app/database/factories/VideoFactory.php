<?php

namespace Database\Factories;

use App\Enums\ProductionStatus;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'script' => fake()->paragraphs(3, true),
            'duration_seconds' => fake()->numberBetween(15, 900),
            'production_status' => fake()->randomElement(ProductionStatus::cases()),
            'recorded_at' => fake()->dateTimeBetween('-3 months'),
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'archived_at' => now(),
        ]);
    }
}
