<?php

namespace App\Http\Requests\Library;

use App\Enums\PlatformSlug;
use App\Enums\ProductionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VideoIndexRequest extends FormRequest
{
    /** @var array<string, string> */
    public const SORTS = [
        'recent' => 'Ajout le plus récent',
        'recorded' => 'Date de tournage',
        'title' => 'Titre (A → Z)',
        'duration' => 'Durée',
    ];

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
            'q' => ['nullable', 'string', 'max:100'],
            'folder' => ['nullable', 'integer', Rule::exists('folders', 'id')],
            'status' => ['nullable', Rule::enum(ProductionStatus::class)],
            'category' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'platform' => ['nullable', Rule::enum(PlatformSlug::class)],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'archived' => ['nullable', 'boolean'],
        ];
    }
}
