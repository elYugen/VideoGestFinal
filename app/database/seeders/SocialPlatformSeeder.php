<?php

namespace Database\Seeders;

use App\Enums\PlatformSlug;
use App\Models\SocialPlatform;
use Illuminate\Database\Seeder;

/**
 * Données de référence : les trois plateformes supportées. Idempotent.
 */
class SocialPlatformSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PlatformSlug::cases() as $slug) {
            SocialPlatform::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $slug->label(), 'color' => $slug->color(), 'is_enabled' => true],
            );
        }
    }
}
