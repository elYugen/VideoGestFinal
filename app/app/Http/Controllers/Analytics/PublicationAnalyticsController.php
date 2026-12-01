<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\StatisticSnapshot;
use App\Models\VideoPlatform;
use Illuminate\View\View;

/**
 * Évolution d'une publication depuis sa mise en ligne, à partir de l'historique des relevés.
 */
class PublicationAnalyticsController extends Controller
{
    public function __invoke(Publication $publication): View
    {
        $publication->load(['statistic', 'account.platform', 'videoPlatform.video:id,title', 'snapshots']);

        $milestones = collect(config('creatoros.analytics.milestones'))
            ->map(fn (int $seconds, string $milestone): ?StatisticSnapshot => $publication->snapshots->firstWhere('milestone', $milestone));

        $points = $publication->snapshots
            ->filter(fn (StatisticSnapshot $snapshot): bool => $snapshot->views !== null)
            ->map(fn (StatisticSnapshot $snapshot): array => [
                'x' => round($snapshot->age_seconds / 3600, 1),
                'y' => $snapshot->views,
            ])
            ->values();

        return view('analytics.publication', [
            'publication' => $publication,
            'linkableVariants' => VideoPlatform::query()
                ->with('video:id,title')
                ->whereHas('video')
                ->where('social_platform_id', $publication->account->social_platform_id)
                ->where(fn ($query) => $query->whereDoesntHave('publication')->orWhere('id', $publication->video_platform_id))
                ->latest('updated_at')
                ->get(),
            'milestones' => $milestones,
            'chart' => [
                'labels' => $points->pluck('x')->all(),
                'datasets' => $points->isEmpty() ? [] : [[
                    'label' => 'Vues',
                    'color' => $publication->account->platform->slug->color(),
                    'data' => $points->pluck('y')->all(),
                ]],
            ],
        ]);
    }
}
