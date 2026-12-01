<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\PlanningStatus;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\VideoPlatform;
use App\Services\Analytics\AnalyticsPeriod;
use App\Services\Analytics\AnalyticsReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tableau de bord. Les statistiques ne sont affichées que si elles proviennent
 * de données synchronisées : sans compte connecté, l'écran l'indique au lieu d'inventer des chiffres.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $requested = $request->query('period');
        $period = AnalyticsPeriod::preset(is_string($requested) ? $requested : AnalyticsPeriod::DEFAULT);
        $report = new AnalyticsReport($period);

        $upcoming = VideoPlatform::query()
            ->with(['video:id,title', 'platform:id,slug,name'])
            ->whereHas('video')
            ->where('status', PlanningStatus::Scheduled)
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();

        $accountsNeedingAttention = SocialAccount::query()
            ->with('platform')
            ->whereIn('status', array_values(array_filter(AccountStatus::cases(), fn (AccountStatus $status): bool => $status->needsAttention())))
            ->get();

        return view('dashboard', [
            'period' => $period,
            'periods' => AnalyticsPeriod::PRESETS,
            'connectedAccountsCount' => SocialAccount::query()->where('status', '!=', AccountStatus::Disconnected)->count(),
            'upcoming' => $upcoming,
            'accountsNeedingAttention' => $accountsNeedingAttention,
            'alerts' => $request->user()->unreadNotifications()->limit(10)->get(),
            'totals' => $report->totals(),
            'previousTotals' => (new AnalyticsReport($period->previous()))->totals(),
            'followers' => $report->followers(),
            'followersSeries' => $report->followersSeries(),
            'viewsSeries' => $report->viewsSeries(),
            'latestPublications' => Publication::query()
                ->with(['statistic', 'account.platform', 'videoPlatform.video:id,title'])
                ->latest('published_at')
                ->limit(5)
                ->get(),
            'topPublications' => $report->topPublications('views', 5),
        ]);
    }
}
