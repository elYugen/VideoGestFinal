<?php

namespace App\Models;

use App\Enums\IdeaPriority;
use App\Enums\IdeaStatus;
use App\Enums\PlatformSlug;
use Database\Factories\ContentIdeaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'category_id', 'title', 'hook', 'title_options', 'description', 'script', 'notes',
    'priority', 'status', 'target_platforms', 'archived_at',
])]
class ContentIdea extends Model
{
    /** @use HasFactory<ContentIdeaFactory> */
    use HasFactory;

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Vidéo issue de cette idée, une fois transformée.
     *
     * @return HasOne<Video, $this>
     */
    public function video(): HasOne
    {
        return $this->hasOne(Video::class);
    }

    /** @return BelongsToMany<Hashtag, $this> */
    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, 'content_idea_hashtag')->withPivot('position')->orderByPivot('position');
    }

    /**
     * Plateformes visées, dans l'ordre du catalogue (les valeurs inconnues sont ignorées).
     *
     * @return list<PlatformSlug>
     */
    public function targetPlatformSlugs(): array
    {
        $selected = $this->target_platforms ?? [];

        return array_values(array_filter(
            PlatformSlug::cases(),
            fn (PlatformSlug $slug): bool => in_array($slug->value, $selected, true),
        ));
    }

    public function scriptWordCount(): int
    {
        return preg_match_all('/\S+/u', (string) $this->script);
    }

    /**
     * Durée de lecture à voix haute estimée, au débit configuré (creatoros.ideas.words_per_minute).
     * Simple calcul indicatif : ce n'est pas une statistique de plateforme.
     */
    public function estimatedSpeakingSeconds(): ?int
    {
        $words = $this->scriptWordCount();

        return $words === 0 ? null : (int) ceil($words / config('creatoros.ideas.words_per_minute') * 60);
    }

    public function isConverted(): bool
    {
        return $this->status === IdeaStatus::Converted;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => IdeaStatus::class,
            'title_options' => 'array',
            'target_platforms' => 'array',
            'priority' => IdeaPriority::class,
            'archived_at' => 'datetime',
        ];
    }
}
