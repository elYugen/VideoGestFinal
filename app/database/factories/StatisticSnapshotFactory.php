<?php

namespace Database\Factories;

use App\Models\Publication;
use App\Models\StatisticSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatisticSnapshot>
 */
class StatisticSnapshotFactory extends Factory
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
            'captured_at' => now(),
            'age_seconds' => 86400,
            'milestone' => null,
            'views' => fake()->numberBetween(100, 50000),
        ];
    }

    /** Relevé de jalon (« 24h »…) cohérent avec la date de publication. */
    public function milestone(Publication $publication, string $milestone): static
    {
        $age = config("creatoros.analytics.milestones.{$milestone}");

        return $this->for($publication)->state(fn (array $attributes): array => [
            'milestone' => $milestone,
            'age_seconds' => $age,
            'captured_at' => $publication->published_at->copy()->addSeconds($age),
        ]);
    }
}
