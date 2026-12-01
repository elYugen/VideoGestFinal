<?php

namespace App\Http\Requests\Library;

use App\Models\Folder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FolderRequest extends FormRequest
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
        /** @var Folder|null $folder */
        $folder = $this->route('folder');

        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('folders', 'name')
                    ->where(fn ($query) => $query->where('parent_id', $this->input('parent_id', $folder?->parent_id)))
                    ->ignore($folder),
            ],
            'parent_id' => [
                'nullable', 'integer', Rule::exists('folders', 'id'),
                // Un dossier ne peut pas être son propre parent.
                Rule::notIn(array_filter([$folder?->id])),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => 'Un dossier porte déjà ce nom à cet endroit.'];
    }
}
