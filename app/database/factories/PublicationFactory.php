<?php

namespace Database\Factories;

use App\Enums\MediaType;
use App\Models\Publication;
use App\Models\SocialAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Publication>
 */
class PublicationFactory extends Factory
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
            'external_id' => fake()->unique()->bothify('pub-##########'),
            'media_type' => MediaType::Video,
            'title' => fake()->sentence(5),
            'caption' => fake()->paragraph(),
            'permalink' => fake()->url(),
            'duration_seconds' => fake()->numberBetween(15, 900),
            'published_at' => fake()->dateTimeBetween('-2 months'),
        ];
    }
}
