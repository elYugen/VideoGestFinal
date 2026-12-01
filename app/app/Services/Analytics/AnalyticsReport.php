<?php

namespace App\Services\Analytics;

use App\Enums\PlatformSlug;
use App\Models\AccountDailyMetric;
use App\Models\AccountSnapshot;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\Statistic;
use App\Models\StatisticSnapshot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Calculs analytics à partir des seules données synchronisées.
 *
 * Règle : une métrique sans aucune valeur mesurée vaut NULL (affichée « — »), jamais 0.
 * Les sommes ne portent que sur les valeurs effectivement fournies par les plateformes.
 */
final class AnalyticsReport
{
    /** @var list<string> */
    public const PUBLICATION_TOTALS = ['likes', 'comments', 'shares', 'saves'];

    /** @var array<string, string> */
    public const RANKINGS = [
        'views' => 'Vues',
        'likes' => 'Likes',
        'comments' => 'Commentaires',
        'shares' => 'Partages',
        'engagement_rate' => 'Engagement',
    ];

    /** @var Collection<int, SocialAccount>|null Comptes concernés, chargés une seule fois. */
    private ?Collection $accounts = null;

    public function __construct(
        private readonly AnalyticsPeriod $period,
        private readonly ?PlatformSlug $platform = null,
    ) {}

    /**
     * Totaux de la période : vues quotidiennes des comptes, interactions des publications de la période.
     *
     * @return array{publications: int, views: ?int, likes: ?int, comments: ?int, shares: ?int, saves: ?int}
     */
    public function totals(): array
    {
        $views = $this->dailyMetrics()
            ->selectRaw('SUM(views) AS total, COUNT(views) AS measured')
            ->first();

        $columns = collect(self::PUBLICATION_TOTALS)
            ->map(fn (string $column): string => "SUM({$column}) AS {$column}, COUNT({$column}) AS {$column}_measured")
            ->implode(', ');

        $statistics = Statistic::query()
            ->whereIn('publication_id', $this->publications()->select('publications.id'))
            ->selectRaw($columns)
            ->first();

        $totals = [
            'publications' => $this->publications()->count(),
            'views' => $views?->measured > 0 ? (int) $views->total : null,
        ];

        foreach (self::PUBLICATION_TOTALS as $column) {
            $totals[$column] = $statistics?->{"{$column}_measured"} > 0 ? (int) $statistics->{$column} : null;
        }

        return $totals;
    }

    /**
     * Abonnés actuels (dernier relevé de chaque compte) et évolution sur la période.
     *
     * @return array{current: ?int, delta: ?int}
     */
    public function followers(): array
    {
        $current = null;
        $delta = null;

        foreach ($this->accountIds() as $accountId) {
            $latest = $this->followerSnapshots($accountId)
                ->where('captured_at', '<=', $this->period->end)
                ->latest('captured_at')
                ->value('followers_count');

            if ($latest === null) {
                continue;
            }

            $baseline = $this->followerSnapshots($accountId)->where('captured_at', '<=', $this->period->start)->latest('captured_at')->value('followers_count')
                ?? $this->followerSnapshots($accountId)->where('captured_at', '>=', $this->period->start)->oldest('captured_at')->value('followers_count');

            $current = ($current ?? 0) + $latest;
            $delta = ($delta ?? 0) + ($latest - $baseline);
        }

        return ['current' => $current, 'delta' => $delta];
    }

    /**
     * Abonnés jour par jour et par plateforme (dernier relevé connu de chaque compte, reporté).
     *
     * @return array{labels: list<string>, datasets: list<array{label: string, color: string, data: list<?int>}>}
     */
    public function followersSeries(): array
    {
        $days = collect($this->period->dayKeys());
        $byPlatform = [];

        foreach ($this->accounts() as $account) {
            $baseline = $this->followerSnapshots($account->id)->where('captured_at', '<', $this->period->start)->latest('captured_at')->value('followers_count');

            $lastPerDay = $this->followerSnapshots($account->id)
                ->whereBetween('captured_at', [$this->period->start, $this->period->end])
                ->orderBy('captured_at')
                ->get(['captured_at', 'followers_count'])
                ->mapWithKeys(fn (AccountSnapshot $snapshot): array => [$snapshot->captured_at->toDateString() => $snapshot->followers_count]);

            $value = $baseline;
            $series = $days->map(function (string $day) use (&$value, $lastPerDay): ?int {
                return $value = $lastPerDay[$day] ?? $value;
            });

            $slug = $account->platform->slug->value;
            $byPlatform[$slug] = isset($byPlatform[$slug])
                ? $byPlatform[$slug]->zip($series)->map(fn (Collection $pair): ?int => $pair[0] === null && $pair[1] === null ? null : (int) $pair[0] + (int) $pair[1])
                : $series;
        }

        return $this->chart($days, $byPlatform);
    }

    /**
     * Vues quotidiennes par plateforme (séries fournies par les API analytics des comptes).
     *
     * @return array{labels: list<string>, datasets: list<array{label: string, color: string, data: list<?int>}>}
     */
    public function viewsSeries(): array
    {
        $days = collect($this->period->dayKeys());

        $rows = $this->dailyMetrics()
            ->join('social_accounts', 'social_accounts.id', '=', 'account_daily_metrics.social_account_id')
            ->join('social_platforms', 'social_platforms.id', '=', 'social_accounts.social_platform_id')
            ->whereNotNull('account_daily_metrics.views')
            ->groupBy('social_platforms.slug', 'account_daily_metrics.date')
            ->selectRaw('social_platforms.slug AS slug, account_daily_metrics.date AS day, SUM(account_daily_metrics.views) AS views')
            ->get();

        $byPlatform = $rows->groupBy('slug')->map(function (Collection $platformRows) use ($days): Collection {
            $values = $platformRows->mapWithKeys(fn ($row): array => [substr((string) $row->day, 0, 10) => (int) $row->views]);

            return $days->map(fn (string $day): ?int => $values[$day] ?? null);
        })->all();

        return $this->chart($days, $byPlatform);
    }

    /**
     * Publications de la période classées selon une métrique (seules celles où elle est mesurée).
     *
     * @return Collection<int, Publication>
     */
    public function topPublications(string $metric = 'views', int $limit = 10): Collection
    {
        $metric = array_key_exists($metric, self::RANKINGS) ? $metric : 'views';

        return $this->publications()
            ->join('statistics', 'statistics.publication_id', '=', 'publications.id')
            ->whereNotNull("statistics.{$metric}")
            ->orderByDesc("statistics.{$metric}")
            ->select('publications.*')
            ->with(['statistic', 'account.platform', 'videoPlatform.video:id,title'])
            ->limit($limit)
            ->get();
    }

    /**
     * Vues moyennes au jalon de référence (24 h) selon le jour et le créneau de publication.
     *
     * @return array{milestone: string, cells: array<int, array<int, array{count: int, average: int}>>, max: int, sample: int}|null
     */
    public function timing(): ?array
    {
        $milestone = config('creatoros.analytics.timing_milestone');

        $snapshots = StatisticSnapshot::query()
            ->where('milestone', $milestone)
            ->whereNotNull('views')
            ->whereIn('publication_id', $this->publications()->select('publications.id'))
            ->with('publication:id,published_at')
            ->get(['publication_id', 'views']);

        if ($snapshots->isEmpty()) {
            return null;
        }

        $cells = [];

        foreach ($snapshots->groupBy(fn (StatisticSnapshot $snapshot): string => $snapshot->publication->published_at->isoWeekday().'-'.intdiv($snapshot->publication->published_at->hour, 3)) as $key => $group) {
            [$weekday, $slot] = array_map('intval', explode('-', $key));
            $cells[$weekday][$slot] = ['count' => $group->count(), 'average' => (int) round($group->avg('views'))];
        }

        return [
            'milestone' => $milestone,
            'cells' => $cells,
            'max' => (int) collect($cells)->flatten(1)->max('average'),
            'sample' => $snapshots->count(),
        ];
    }

    /**
     * Comparaison des plateformes sur la période.
     *
     * @return Collection<int, array{platform: SocialPlatform, publications: int, views: ?int, average_views: ?int, average_engagement: ?float, average_milestone_views: ?int}>
     */
    public function platformComparison(): Collection
    {
        $milestone = config('creatoros.analytics.timing_milestone');

        return SocialPlatform::query()
            ->when($this->platform, fn ($query, PlatformSlug $slug) => $query->where('slug', $slug))
            ->orderBy('id')
            ->get()
            ->map(function (SocialPlatform $platform) use ($milestone): array {
                $publicationIds = (new self($this->period, $platform->slug))->publications()->select('publications.id');

                $statistics = Statistic::query()
                    ->whereIn('publication_id', $publicationIds)
                    ->selectRaw('SUM(views) AS views, COUNT(views) AS measured, AVG(views) AS average_views, AVG(engagement_rate) AS average_engagement')
                    ->first();

                $milestoneViews = StatisticSnapshot::query()
                    ->whereIn('publication_id', $publicationIds)
                    ->where('milestone', $milestone)
                    ->avg('views');

                return [
                    'platform' => $platform,
                    'publications' => (new self($this->period, $platform->slug))->publications()->count(),
                    'views' => $statistics?->measured > 0 ? (int) $statistics->views : null,
                    'average_views' => $statistics?->average_views !== null ? (int) round((float) $statistics->average_views) : null,
                    'average_engagement' => $statistics?->average_engagement !== null ? round((float) $statistics->average_engagement, 2) : null,
                    'average_milestone_views' => $milestoneViews !== null ? (int) round((float) $milestoneViews) : null,
                ];
            });
    }

    /**
     * @return Builder<Publication>
     */
    public function publications(): Builder
    {
        return Publication::query()
            ->whereBetween('publications.published_at', [$this->period->start, $this->period->end])
            ->whereIn('publications.social_account_id', $this->accountIds());
    }

    /**
     * @return Builder<AccountDailyMetric>
     */
    private function dailyMetrics(): Builder
    {
        return AccountDailyMetric::query()
            ->whereBetween('account_daily_metrics.date', [$this->period->start->toDateString(), $this->period->end->toDateString()])
            ->whereIn('account_daily_metrics.social_account_id', $this->accountIds());
    }

    /**
     * @return Builder<AccountSnapshot>
     */
    private function followerSnapshots(int $accountId): Builder
    {
        return AccountSnapshot::query()->where('social_account_id', $accountId)->whereNotNull('followers_count');
    }

    /**
     * @return Collection<int, SocialAccount>
     */
    private function accounts(): Collection
    {
        return $this->accounts ??= SocialAccount::query()
            ->with('platform')
            ->when($this->platform, fn ($query, PlatformSlug $slug) => $query->whereHas('platform', fn ($query) => $query->where('slug', $slug)))
            ->orderBy('social_platform_id')
            ->get();
    }

    /**
     * @return list<int>
     */
    private function accountIds(): array
    {
        return $this->accounts()->modelKeys();
    }

    /**
     * @param  Collection<int, string>  $days
     * @param  array<string, Collection<int, ?int>>  $byPlatform
     * @return array{labels: list<string>, datasets: list<array{label: string, color: string, data: list<?int>}>}
     */
    private function chart(Collection $days, array $byPlatform): array
    {
        $datasets = collect(PlatformSlug::cases())
            ->filter(fn (PlatformSlug $slug): bool => isset($byPlatform[$slug->value]) && $byPlatform[$slug->value]->contains(fn ($value): bool => $value !== null))
            ->map(fn (PlatformSlug $slug): array => [
                'label' => $slug->label(),
                'color' => $slug->color(),
                'data' => $byPlatform[$slug->value]->values()->all(),
            ])
            ->values()
            ->all();

        return ['labels' => $days->all(), 'datasets' => $datasets];
    }
}
