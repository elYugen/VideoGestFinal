<?php

namespace App\Http\Requests\Library;

use App\Enums\ProductionStatus;
use App\Services\Library\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création et modification d'une vidéo de la bibliothèque.
 */
class VideoRequest extends FormRequest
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
        $library = config('creatoros.library');

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'script' => ['nullable', 'string', 'max:200000'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'production_status' => ['required', Rule::enum(ProductionStatus::class)],
            'recorded_at' => ['nullable', 'date'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'folder_id' => ['nullable', 'integer', Rule::exists('folders', 'id')],
            'categories' => ['nullable', 'string', 'max:500'],
            'tags' => ['nullable', 'string', 'max:500'],
            'hashtags' => ['nullable', 'string', 'max:2000'],
            'video_file' => [
                'nullable',
                'file',
                'mimetypes:'.implode(',', $library['video_mimetypes']),
                'max:'.UploadLimits::effectiveKilobytes($library['max_video_mb']),
            ],
            'thumbnail' => [
                'nullable',
                'image',
                'mimetypes:'.implode(',', $library['thumbnail_mimetypes']),
                'max:'.UploadLimits::effectiveKilobytes($library['max_thumbnail_mb']),
            ],
            'remove_thumbnail' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Champs enregistrés directement sur la vidéo (les fichiers et la taxonomie sont traités à part).
     *
     * @return array<string, mixed>
     */
    public function videoAttributes(): array
    {
        return $this->safe()->only([
            'title', 'description', 'script', 'notes', 'production_status',
            'recorded_at', 'duration_seconds', 'folder_id',
        ]);
    }
}
