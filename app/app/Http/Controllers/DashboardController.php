<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\PlanningStatus;
use App\Models\SocialAccount;
use App\Models\VideoPlatform;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tableau de bord. Les statistiques ne sont affichées que si elles proviennent
 * de données synchronisées : sans compte connecté, l'écran l'indique au lieu d'inventer des chiffres.
 */
class DashboardController extends Controller
{
    /** @var array<string, string> */
    public const PERIODS = [
        '7d' => '7 jours',
        '30d' => '30 jours',
        '90d' => '90 jours',
        '12m' => '12 mois',
    ];

    public function __invoke(Request $request): View
    {
        $requested = $request->query('period');
        $period = is_string($requested) && array_key_exists($requested, self::PERIODS) ? $requested : '30d';

        $upcoming = VideoPlatform::query()
            ->with(['video:id,title', 'platform:id,slug,name'])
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
            'periods' => self::PERIODS,
            'connectedAccountsCount' => SocialAccount::query()->where('status', '!=', AccountStatus::Disconnected)->count(),
            'upcoming' => $upcoming,
            'accountsNeedingAttention' => $accountsNeedingAttention,
        ]);
    }
}
