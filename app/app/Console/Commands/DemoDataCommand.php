<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Enums\MediaType;
use App\Enums\PlatformSlug;
use App\Models\AccountDailyMetric;
use App\Models\AccountSnapshot;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\Statistic;
use App\Models\StatisticSnapshot;
use Carbon\CarbonImmutable;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Données de démonstration pour visualiser le tableau de bord et les analytics avant la connexion
 * des vrais comptes. Elles sont clairement identifiées (comptes « demo-… », bandeau dans l'interface),
 * refusées dès qu'un compte réel existe, et supprimables d'une commande.
 */
class DemoDataCommand extends Command
{
    protected $signature = 'creatoros:demo {--remove : Supprime toutes les données de démonstration}';

    protected $description = 'Installe (ou supprime) des données de démonstration clairement identifiées';

    /** Âge maximal (en heures) au-delà duquel une publication n'évolue presque plus. */
    private const MATURITY_HOURS = 720;

    /**
     * Profil fictif par plateforme.
     *
     * @var array<string, array{followers: int, growth: int, daily_views: int, publications: int, typical_views: int, media: MediaType}>
     */
    private const PROFILES = [
        'youtube' => ['followers' => 4200, 'growth' => 14, 'daily_views' => 2400, 'publications' => 10, 'typical_views' => 6000, 'media' => MediaType::Video],
        'tiktok' => ['followers' => 12500, 'growth' => 55, 'daily_views' => 9000, 'publications' => 22, 'typical_views' => 14000, 'media' => MediaType::Video],
        'instagram' => ['followers' => 3100, 'growth' => 8, 'daily_views' => 1700, 'publications' => 14, 'typical_views' => 3500, 'media' => MediaType::Reel],
    ];

    /** @var list<string> */
    private const TITLES = [
        '3 jours à Lisbonne avec 100 €', 'Mon setup de montage 2026', 'Le tram 28 à 7 h du matin', 'Tester un objectif à 50 €',
        'Ce que personne ne dit sur Porto', 'Routine du dimanche', 'Monter une vidéo en 10 minutes', 'Les 5 erreurs de débutant',
        'Road trip en Andalousie', 'Mon matériel caméra', 'Une journée de tournage', 'Réponse à vos questions', 'Avant / après étalonnage',
        'Le meilleur pastel de nata ?', 'Filmer au smartphone de nuit', 'Mes réglages audio', 'Week-end à Séville', 'Coulisses du montage',
    ];

    /** @var list<int> */
    private const HOURS = [7, 8, 12, 13, 17, 18, 19, 20, 21];

    public function handle(): int
    {
        if ($this->option('remove')) {
            return $this->remove();
        }

        if (SocialAccount::query()->whereNot(fn ($query) => $query->demo())->exists()) {
            $this->components->error('Des comptes réels sont connectés : les données de démonstration ne sont jamais mélangées aux vraies.');

            return self::FAILURE;
        }

        if (SocialAccount::query()->demo()->exists()) {
            $this->components->warn('Les données de démonstration sont déjà installées. Supprime-les avec : php artisan creatoros:demo --remove');

            return self::SUCCESS;
        }

        mt_srand(2026);
        (new SocialPlatformSeeder)->run();

        DB::transaction(function (): void {
            foreach (self::PROFILES as $slug => $profile) {
                $this->seedAccount(PlatformSlug::from($slug), $profile);
            }
        });

        $this->components->info('Données de démonstration installées. Un bandeau le rappelle dans l\'interface.');
        $this->components->bulletList(['Pour les supprimer : php artisan creatoros:demo --remove']);

        return self::SUCCESS;
    }

    private function remove(): int
    {
        $accounts = SocialAccount::query()->demo()->get();

        DB::transaction(fn () => $accounts->each->delete());

        $this->components->info($accounts->isEmpty()
            ? 'Aucune donnée de démonstration à supprimer.'
            : 'Données de démonstration supprimées ('.$accounts->count().' comptes et tout leur historique).');

        return self::SUCCESS;
    }

    /**
     * @param  array{followers: int, growth: int, daily_views: int, publications: int, typical_views: int, media: MediaType}  $profile
     */
    private function seedAccount(PlatformSlug $slug, array $profile): void
    {
        $now = CarbonImmutable::now();
        $account = SocialAccount::query()->create([
            'social_platform_id' => SocialPlatform::query()->where('slug', $slug)->value('id'),
            'external_id' => SocialAccount::DEMO_PREFIX.$slug->value,
            'username' => 'demo_'.$slug->value,
            'display_name' => 'Démo '.$slug->label(),
            'status' => AccountStatus::Connected,
            'last_synced_at' => $now,
        ]);

        $followers = $profile['followers'];

        for ($daysAgo = 120; $daysAgo >= 0; $daysAgo--) {
            $day = $now->subDays($daysAgo);
            $followers += (int) round($profile['growth'] * $this->random(0.3, 1.9));

            AccountSnapshot::query()->create([
                'social_account_id' => $account->id,
                'captured_at' => $day->setTime(8, 0),
                'followers_count' => $followers,
            ]);

            AccountDailyMetric::query()->create([
                'social_account_id' => $account->id,
                'date' => $day->toDateString(),
                'views' => (int) round($profile['daily_views'] * $this->random(0.6, 1.4) * ($day->isWeekend() ? 1.25 : 1)),
            ]);
        }

        for ($index = 0; $index < $profile['publications']; $index++) {
            $publishedAt = $now->subDays(mt_rand(1, 90))->setTime(self::HOURS[array_rand(self::HOURS)], mt_rand(0, 59));
            $this->seedPublication($account, $profile, $publishedAt, $index);
        }
    }

    /**
     * @param  array{typical_views: int, media: MediaType}  $profile
     */
    private function seedPublication(SocialAccount $account, array $profile, CarbonImmutable $publishedAt, int $index): void
    {
        $finalViews = (int) round($profile['typical_views'] * $this->random(0.2, 2.8) * (in_array($publishedAt->hour, [18, 19, 20], true) ? 1.4 : 1));
        $ageHours = $publishedAt->diffInHours(CarbonImmutable::now());

        $publication = Publication::query()->create([
            'social_account_id' => $account->id,
            'external_id' => SocialAccount::DEMO_PREFIX.$account->id.'-'.$index,
            'media_type' => $profile['media'],
            'title' => 'Démo · '.self::TITLES[array_rand(self::TITLES)],
            'duration_seconds' => mt_rand(20, 600),
            'published_at' => $publishedAt,
            'last_metrics_at' => CarbonImmutable::now(),
        ]);

        Statistic::query()->create([
            'publication_id' => $publication->id,
            'measured_at' => CarbonImmutable::now(),
            ...$this->metrics((int) round($finalViews * $this->curve($ageHours)), $account),
        ]);

        foreach (config('creatoros.analytics.milestones') as $milestone => $seconds) {
            if ($seconds / 3600 <= $ageHours) {
                $this->snapshot($publication, $finalViews, $seconds, $milestone);
            }
        }

        foreach ([6, 12, 36, 72, 168, 336, 504] as $hours) {
            if ($hours <= $ageHours) {
                $this->snapshot($publication, $finalViews, $hours * 3600);
            }
        }
    }

    private function snapshot(Publication $publication, int $finalViews, int $ageSeconds, ?string $milestone = null): void
    {
        StatisticSnapshot::query()->create([
            'publication_id' => $publication->id,
            'captured_at' => $publication->published_at->copy()->addSeconds($ageSeconds),
            'age_seconds' => $ageSeconds,
            'milestone' => $milestone,
            'views' => (int) round($finalViews * $this->curve($ageSeconds / 3600)),
        ]);
    }

    /**
     * @return array<string, int|float|null>
     */
    private function metrics(int $views, SocialAccount $account): array
    {
        $likes = (int) round($views * $this->random(0.03, 0.09));
        $comments = (int) round($views * $this->random(0.002, 0.01));
        $shares = (int) round($views * $this->random(0.002, 0.02));
        $saves = $account->external_id === SocialAccount::DEMO_PREFIX.'youtube' ? null : (int) round($views * $this->random(0.003, 0.02));

        return [
            'views' => $views,
            'likes' => $likes,
            'comments' => $comments,
            'shares' => $shares,
            'saves' => $saves,
            'engagement_rate' => $views > 0 ? round(($likes + $comments + $shares + ($saves ?? 0)) / $views * 100, 4) : null,
        ];
    }

    /** Part des vues finales atteinte à un âge donné (croissance rapide puis plateau). */
    private function curve(float $ageHours): float
    {
        return min(1, log(1 + $ageHours) / log(1 + self::MATURITY_HOURS));
    }

    private function random(float $min, float $max): float
    {
        return $min + mt_rand() / mt_getrandmax() * ($max - $min);
    }
}
