<?php

namespace Database\Factories;

use App\Enums\IdeaStatus;
use App\Models\ContentIdea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentIdea>
 */
class ContentIdeaFactory extends Factory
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
            'hook' => fake()->sentence(),
            'title_options' => [fake()->sentence(4), fake()->sentence(4)],
            'description' => fake()->paragraph(),
            'script' => fake()->paragraphs(3, true),
            'priority' => fake()->numberBetween(1, 3),
            'status' => IdeaStatus::New,
        ];
    }
}
