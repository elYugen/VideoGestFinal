<?php

namespace App\Http\Requests\Calendar;

use App\Enums\PlanningStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création rapide depuis le calendrier : une vidéo existante (ou un simple titre pour en créer une)
 * prévue sur une plateforme à une date donnée.
 */
class CalendarEntryRequest extends FormRequest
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
        return [
            'video_id' => [
                'nullable',
                'required_without:new_video_title',
                'integer',
                Rule::exists('videos', 'id')->whereNull('deleted_at'),
            ],
            'new_video_title' => ['nullable', 'required_without:video_id', 'string', 'max:255'],
            'social_platform_id' => [
                'required',
                'integer',
                Rule::exists('social_platforms', 'id'),
                Rule::unique('video_platforms', 'social_platform_id')->where('video_id', $this->integer('video_id') ?: null),
            ],
            'status' => ['required', Rule::enum(PlanningStatus::class)->except([PlanningStatus::Published])],
            'scheduled_at' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'video_id.required_without' => 'Choisis une vidéo ou donne un titre pour en créer une.',
            'new_video_title.required_without' => 'Choisis une vidéo ou donne un titre pour en créer une.',
            'social_platform_id.unique' => 'Cette vidéo est déjà prévue sur cette plateforme.',
        ];
    }
}
