<?php

namespace App\Http\Requests\Ideas;

use App\Enums\IdeaPriority;
use App\Enums\IdeaStatus;
use App\Enums\PlatformSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Création et modification d'une idée de contenu.
 */
class ContentIdeaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $statuses = IdeaStatus::selectable();

        /** Une idée déjà transformée garde son statut : il n'est plus modifiable à la main. */
        if ($this->route('idea')?->isConverted()) {
            $statuses[] = IdeaStatus::Converted;
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'hook' => ['nullable', 'string', 'max:500'],
            'title_options' => ['nullable', 'string', 'max:3000'],
            'description' => ['nullable', 'string', 'max:10000'],
            'script' => ['nullable', 'string', 'max:200000'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'priority' => ['required', Rule::enum(IdeaPriority::class)],
            'status' => ['required', Rule::enum(IdeaStatus::class)->only($statuses)],
            'category' => ['nullable', 'string', 'max:100'],
            'target_platforms' => ['nullable', 'array'],
            'target_platforms.*' => ['distinct', Rule::enum(PlatformSlug::class)],
            'hashtags' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Champs enregistrés directement sur l'idée (catégorie et hashtags sont traités à part).
     *
     * @return array<string, mixed>
     */
    public function ideaAttributes(): array
    {
        return [
            ...$this->safe()->only(['title', 'hook', 'description', 'script', 'notes', 'priority', 'status']),
            'title_options' => $this->titleOptions(),
            'target_platforms' => array_values($this->validated('target_platforms') ?? []),
        ];
    }

    /**
     * Titres alternatifs : un par ligne, sans doublons ni lignes vides.
     *
     * @return list<string>|null
     */
    private function titleOptions(): ?array
    {
        $options = collect(preg_split('/\R/u', (string) $this->validated('title_options')))
            ->map(fn (string $line): string => Str::squish($line))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $options === [] ? null : $options;
    }
}
