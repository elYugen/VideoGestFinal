<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\PlatformSlug;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialAccount>
 */
class SocialAccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'social_platform_id' => fn (): int => self::platformId(PlatformSlug::YouTube),
            'external_id' => fake()->unique()->bothify('test-########'),
            'username' => fake()->userName(),
            'display_name' => fake()->name(),
            'status' => AccountStatus::Connected,
            'access_token' => fake()->sha256(),
            'refresh_token' => fake()->sha256(),
            'token_expires_at' => now()->addHour(),
            'granted_scopes' => [],
        ];
    }

    public function forPlatform(PlatformSlug $slug): static
    {
        return $this->state(fn (array $attributes): array => [
            'social_platform_id' => self::platformId($slug),
        ]);
    }

    public function tokenExpired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AccountStatus::TokenExpired,
            'token_expires_at' => now()->subHour(),
        ]);
    }

    private static function platformId(PlatformSlug $slug): int
    {
        return SocialPlatform::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug->label(), 'color' => $slug->color()],
        )->id;
    }
}
