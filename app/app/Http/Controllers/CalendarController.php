<?php

namespace App\Http\Controllers;

use App\Enums\PlanningStatus;
use App\Enums\ProductionStatus;
use App\Http\Requests\Calendar\CalendarEntryRequest;
use App\Http\Requests\Calendar\CalendarEventsRequest;
use App\Http\Requests\Calendar\RescheduleRequest;
use App\Models\SocialPlatform;
use App\Models\Video;
use App\Models\VideoPlatform;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Calendrier éditorial : chaque déclinaison vidéo × plateforme datée est un événement.
 * Les dates sont des rappels personnels : rien n'est jamais publié automatiquement.
 */
class CalendarController extends Controller
{
    public function index(): View
    {
        return view('calendar.index', [
            'platforms' => SocialPlatform::query()->orderBy('id')->get(['id', 'slug', 'name']),
            'statuses' => PlanningStatus::cases(),
            'videos' => Video::query()->whereNull('archived_at')->latest()->get(['id', 'title']),
            'unscheduled' => VideoPlatform::query()
                ->with(['video:id,title', 'platform:id,slug,name'])
                ->whereHas('video', fn ($query) => $query->whereNull('archived_at'))
                ->whereNull('scheduled_at')
                ->whereNotIn('status', [PlanningStatus::Published, PlanningStatus::Cancelled])
                ->latest('updated_at')
                ->get(),
        ]);
    }

    public function events(CalendarEventsRequest $request): JsonResponse
    {
        $start = $request->rangeStart();
        $end = $request->rangeEnd();
        $filters = $request->validated();

        $variants = VideoPlatform::query()
            ->with(['video:id,title', 'platform:id,slug,name'])
            ->whereHas('video')
            ->where(function ($query) use ($start, $end): void {
                $query->where(fn ($query) => $query
                    ->where('status', '!=', PlanningStatus::Published)
                    ->where('scheduled_at', '>=', $start)
                    ->where('scheduled_at', '<', $end))
                    ->orWhere(fn ($query) => $query
                        ->where('status', PlanningStatus::Published)
                        ->whereRaw('COALESCE(published_at, scheduled_at) >= ? AND COALESCE(published_at, scheduled_at) < ?', [$start, $end]));
            })
            ->when($filters['platforms'] ?? null, fn ($query, array $slugs) => $query->whereHas('platform', fn ($query) => $query->whereIn('slug', $slugs)))
            ->when($filters['statuses'] ?? null, fn ($query, array $statuses) => $query->whereIn('status', $statuses))
            ->get();

        return response()->json($variants->map(fn (VideoPlatform $variant): array => $this->toEvent($variant))->values());
    }

    public function store(CalendarEntryRequest $request): JsonResponse
    {
        $variant = DB::transaction(function () use ($request): VideoPlatform {
            $video = $request->filled('video_id')
                ? Video::query()->findOrFail($request->integer('video_id'))
                : Video::query()->create([
                    'title' => $request->string('new_video_title')->squish()->toString(),
                    'production_status' => ProductionStatus::Idea,
                ]);

            return $video->platforms()->create($request->safe()->only(['social_platform_id', 'status', 'scheduled_at']));
        });

        return response()->json($this->toEvent($variant->load(['video:id,title', 'platform:id,slug,name'])), 201);
    }

    public function reschedule(RescheduleRequest $request, VideoPlatform $variant): JsonResponse
    {
        abort_if($variant->status === PlanningStatus::Published, 422, 'Une publication déjà publiée ne se déplace pas.');

        $variant->update(['scheduled_at' => $request->validated('scheduled_at')]);

        return response()->json($this->toEvent($variant->load(['video:id,title', 'platform:id,slug,name'])));
    }

    /**
     * @return array<string, mixed>
     */
    private function toEvent(VideoPlatform $variant): array
    {
        $isPublished = $variant->status === PlanningStatus::Published;
        $date = $isPublished ? ($variant->published_at ?? $variant->scheduled_at) : $variant->scheduled_at;
        $color = $variant->platform->slug->color();

        return [
            'id' => (string) $variant->id,
            'title' => $variant->title ?: $variant->video->title,
            'start' => $date?->format('Y-m-d\TH:i:s'),
            'allDay' => false,
            'editable' => ! $isPublished,
            'backgroundColor' => $color,
            'borderColor' => $color,
            'url' => route('library.show', $variant->video_id).'#plateformes',
            'classNames' => ['status-'.$variant->status->value],
            'extendedProps' => [
                'platform' => $variant->platform->name,
                'platformSlug' => $variant->platform->slug->value,
                'status' => $variant->status->value,
                'statusLabel' => $variant->status->label(),
                'rescheduleUrl' => route('calendar.reschedule', $variant),
            ],
        ];
    }
}
