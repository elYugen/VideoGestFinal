<?php

namespace App\Http\Requests\Library;

use App\Enums\PlanningStatus;
use App\Models\Video;
use App\Models\VideoPlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Déclinaison d'une vidéo pour une plateforme : texte, hashtags, statut et date prévue.
 * La date n'est qu'un rappel : CreatorOS ne publie jamais.
 */
class VideoPlatformRequest extends FormRequest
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
        /** @var VideoPlatform|null $variant */
        $variant = $this->route('variant');
        /** @var Video|null $video */
        $video = $this->route('video') ?? $variant?->video;

        return [
            'social_platform_id' => [
                Rule::requiredIf($variant === null),
                'integer',
                Rule::exists('social_platforms', 'id'),
                Rule::unique('video_platforms', 'social_platform_id')
                    ->where('video_id', $video?->id)
                    ->ignore($variant),
            ],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'hashtags' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(PlanningStatus::class)],
            'scheduled_at' => [
                Rule::requiredIf($this->input('status') === PlanningStatus::Scheduled->value),
                'nullable',
                'date',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'social_platform_id.unique' => 'Cette vidéo est déjà prévue sur cette plateforme.',
            'scheduled_at.required' => 'Une publication programmée doit avoir une date.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function variantAttributes(): array
    {
        return $this->safe()->only(['social_platform_id', 'title', 'description', 'status', 'scheduled_at', 'notes']);
    }
}
