<?php

namespace Database\Factories;

use App\Enums\PlanningStatus;
use App\Enums\PlatformSlug;
use App\Models\SocialPlatform;
use App\Models\Video;
use App\Models\VideoPlatform;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoPlatform>
 */
class VideoPlatformFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'video_id' => Video::factory(),
            'social_platform_id' => fn (): int => SocialPlatform::query()->firstOrCreate(
                ['slug' => PlatformSlug::YouTube],
                ['name' => PlatformSlug::YouTube->label(), 'color' => PlatformSlug::YouTube->color()],
            )->id,
            'status' => PlanningStatus::Idea,
        ];
    }

    public function scheduled(?\DateTimeInterface $at = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PlanningStatus::Scheduled,
            'scheduled_at' => $at ?? fake()->dateTimeBetween('now', '+1 month'),
        ]);
    }
}
