<?php

namespace App\Services\Library;

use App\Models\Category;
use App\Models\Hashtag;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Transforme les saisies texte (« Vlog, Voyage », « #montage #lisbonne ») en relations.
 */
class LibraryTaxonomy
{
    /**
     * @param  BelongsToMany<Category, *>  $relation
     */
    public function syncCategories(BelongsToMany $relation, ?string $input): void
    {
        $ids = collect($this->splitList($input))
            ->map(fn (string $name): int => Category::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            )->id)
            ->unique()
            ->all();

        $relation->sync($ids);
    }

    /** Catégorie unique (idées) : retrouvée par son slug ou créée. */
    public function resolveCategory(?string $input): ?int
    {
        $name = $this->splitList($input)[0] ?? null;

        return $name === null ? null : Category::query()->firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name],
        )->id;
    }

    /**
     * @param  BelongsToMany<Tag, *>  $relation
     */
    public function syncTags(BelongsToMany $relation, ?string $input): void
    {
        $ids = collect($this->splitList($input))
            ->map(fn (string $name): int => Tag::query()->firstOrCreate(['name' => Str::lower($name)])->id)
            ->unique()
            ->all();

        $relation->sync($ids);
    }

    /**
     * Les hashtags gardent l'ordre de saisie (colonne pivot `position`).
     *
     * @param  BelongsToMany<Hashtag, *>  $relation
     */
    public function syncHashtags(BelongsToMany $relation, ?string $input): void
    {
        $names = collect(preg_split('/[\s,]+/u', (string) $input, flags: PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $raw): string => Hashtag::normalize($raw))
            ->filter()
            ->unique()
            ->values();

        $pivot = [];
        foreach ($names as $position => $name) {
            $pivot[Hashtag::query()->firstOrCreate(['name' => $name])->id] = ['position' => $position];
        }

        $relation->sync($pivot);
    }

    /** « #a #b » pour ré-afficher les hashtags dans un champ texte. */
    public static function hashtagsToText(iterable $hashtags): string
    {
        return collect($hashtags)->map(fn (Hashtag $hashtag): string => '#'.$hashtag->name)->implode(' ');
    }

    /**
     * @return list<string>
     */
    private function splitList(?string $input): array
    {
        return collect(explode(',', (string) $input))
            ->map(fn (string $item): string => Str::squish($item))
            ->filter()
            ->unique(fn (string $item): string => Str::lower($item))
            ->values()
            ->all();
    }
}
