<?php

namespace App\Http\Controllers\Analytics;

use App\Enums\PlatformSlug;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnalyticsRequest;
use App\Models\Publication;
use App\Services\Analytics\AnalyticsPeriod;
use App\Services\Analytics\AnalyticsReport;
use Illuminate\View\View;

/**
 * Analytics : évolution, classements, meilleurs créneaux, comparaison des plateformes.
 * Tout provient des données synchronisées ; rien n'est estimé ni extrapolé.
 */
class AnalyticsController extends Controller
{
    public function __invoke(AnalyticsRequest $request): View
    {
        $period = $request->analyticsPeriod();
        $platform = $request->platform();
        $ranking = $request->validated('ranking') ?? 'views';
        $report = new AnalyticsReport($period, $platform);

        return view('analytics.index', [
            'period' => $period,
            'platform' => $platform,
            'ranking' => $ranking,
            'filters' => $request->validated(),
            'presets' => AnalyticsPeriod::PRESETS,
            'platforms' => PlatformSlug::cases(),
            'rankings' => AnalyticsReport::RANKINGS,
            'hasData' => Publication::query()->exists() || $report->followers()['current'] !== null,
            'totals' => $report->totals(),
            'previousTotals' => (new AnalyticsReport($period->previous(), $platform))->totals(),
            'followers' => $report->followers(),
            'followersSeries' => $report->followersSeries(),
            'viewsSeries' => $report->viewsSeries(),
            'top' => $report->topPublications($ranking),
            'timing' => $report->timing(),
            'comparison' => $report->platformComparison(),
        ]);
    }
}
