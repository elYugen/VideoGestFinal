<?php

namespace App\Http\Requests\Ideas;

use App\Enums\PlatformSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContentIdeaIndexRequest extends FormRequest
{
    /**
     * Onglets de la liste : clé d'URL → libellé.
     *
     * @var array<string, string>
     */
    public const VIEWS = [
        'actives' => 'À travailler',
        'transformees' => 'Transformées',
        'abandonnees' => 'Abandonnées',
        'toutes' => 'Toutes',
    ];

    /** @var array<string, string> */
    public const SORTS = [
        'priority' => 'Priorité',
        'updated' => 'Modifiées récemment',
        'recent' => 'Ajoutées récemment',
        'title' => 'Titre (A → Z)',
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
            'view' => ['nullable', Rule::in(array_keys(self::VIEWS))],
            'category' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'platform' => ['nullable', Rule::enum(PlatformSlug::class)],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ];
    }
}
