<?php

namespace App\Http\Requests;

use App\Enums\SyncStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncLogIndexRequest extends FormRequest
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
            'account' => ['nullable', 'integer', Rule::exists('social_accounts', 'id')],
            'status' => ['nullable', Rule::enum(SyncStatus::class)],
        ];
    }
}
