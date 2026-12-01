<?php

namespace App\Http\Requests\Calendar;

use App\Enums\PlanningStatus;
use App\Enums\PlatformSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Plage demandée par FullCalendar (start inclus, end exclu) et filtres de la page.
 */
class CalendarEventsRequest extends FormRequest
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
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
            'platforms' => ['nullable', 'array'],
            'platforms.*' => [Rule::enum(PlatformSlug::class)],
            'statuses' => ['nullable', 'array'],
            'statuses.*' => [Rule::enum(PlanningStatus::class)],
        ];
    }

    /**
     * FullCalendar envoie des dates ISO, parfois avec décalage horaire : seul le jour compte.
     */
    public function rangeStart(): Carbon
    {
        return Carbon::parse(substr($this->validated('start'), 0, 10))->startOfDay();
    }

    public function rangeEnd(): Carbon
    {
        $end = Carbon::parse(substr($this->validated('end'), 0, 10))->startOfDay();

        return $end->min($this->rangeStart()->addDays(400));
    }
}
