<?php

namespace App\Models;

use App\Enums\PlatformSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'color', 'is_enabled'])]
class SocialPlatform extends Model
{
    /** @return HasMany<SocialAccount, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /** @return HasMany<VideoPlatform, $this> */
    public function videoPlatforms(): HasMany
    {
        return $this->hasMany(VideoPlatform::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'slug' => PlatformSlug::class,
            'is_enabled' => 'boolean',
        ];
    }
}
