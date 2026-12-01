<?php

namespace App\Http\Requests;

use App\Enums\PlatformSlug;
use App\Services\Analytics\AnalyticsPeriod;
use App\Services\Analytics\AnalyticsReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtres de la page Analytics : période (préréglage ou plage personnalisée), plateforme, classement.
 */
class AnalyticsRequest extends FormRequest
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
            'period' => ['nullable', 'string', Rule::in([...array_keys(AnalyticsPeriod::PRESETS), 'custom'])],
            'from' => ['nullable', 'required_if:period,custom', 'date', 'before_or_equal:today'],
            'to' => ['nullable', 'required_if:period,custom', 'date', 'after_or_equal:from', 'before_or_equal:today'],
            'platform' => ['nullable', 'string', Rule::enum(PlatformSlug::class)],
            'ranking' => ['nullable', 'string', Rule::in(array_keys(AnalyticsReport::RANKINGS))],
        ];
    }

    public function analyticsPeriod(): AnalyticsPeriod
    {
        if ($this->validated('period') === 'custom') {
            return AnalyticsPeriod::custom($this->validated('from'), $this->validated('to'));
        }

        return AnalyticsPeriod::preset($this->validated('period') ?? AnalyticsPeriod::DEFAULT);
    }

    public function platform(): ?PlatformSlug
    {
        return PlatformSlug::tryFrom((string) $this->validated('platform'));
    }
}
