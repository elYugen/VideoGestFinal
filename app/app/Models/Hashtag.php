<?php

namespace App\Models;

use Database\Factories\HashtagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Fillable(['name'])]
class Hashtag extends Model
{
    /** @use HasFactory<HashtagFactory> */
    use HasFactory;

    /**
     * Forme canonique stockée : minuscules, sans « # » ni espaces.
     */
    public static function normalize(string $hashtag): string
    {
        return Str::of($hashtag)->trim()->ltrim('#')->replaceMatches('/\s+/u', '')->lower()->toString();
    }

    /** @return BelongsToMany<Video, $this> */
    public function videos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'video_hashtag')->withPivot('position');
    }

    /** @return BelongsToMany<VideoPlatform, $this> */
    public function videoPlatforms(): BelongsToMany
    {
        return $this->belongsToMany(VideoPlatform::class, 'video_platform_hashtag')->withPivot('position');
    }

    /** @return BelongsToMany<ContentIdea, $this> */
    public function contentIdeas(): BelongsToMany
    {
        return $this->belongsToMany(ContentIdea::class, 'content_idea_hashtag')->withPivot('position');
    }

    /** @return Attribute<string, string> */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => self::normalize($value));
    }
}
