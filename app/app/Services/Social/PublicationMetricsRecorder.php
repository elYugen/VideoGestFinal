<?php

namespace App\Services\Social;

use App\Enums\PlatformSlug;
use App\Models\Publication;
use App\Models\Statistic;
use App\Models\StatisticSnapshot;
use App\Models\SyncLog;
use App\Services\Social\Data\PublicationMetricsData;
use App\Support\Database\MetricColumns;

/**
 * Enregistre les métriques d'une publication :
 *  - `statistics` : dernière valeur connue (une métrique non renvoyée garde sa dernière valeur mesurée) ;
 *  - `statistic_snapshots` : historique en ajout seul, aux jalons d'âge (1 h, 24 h…) et périodiquement,
 *    avec l'âge réel du relevé (aucune interpolation).
 */
class PublicationMetricsRecorder
{
    public function record(Publication $publication, PublicationMetricsData $metrics, ?SyncLog $log = null): void
    {
        $now = now();
        $existing = $publication->statistic;
        $previous = $existing ? new PublicationMetricsData($existing->only(MetricColumns::ALL)) : new PublicationMetricsData;
        $merged = $previous->merge($metrics)->values;
        $merged['engagement_rate'] = $this->engagementRate($merged, $publication->account->platform->slug);

        Statistic::query()->updateOrCreate(
            ['publication_id' => $publication->id],
            [...$merged, 'measured_at' => $now],
        );

        $age = (int) max(0, $publication->published_at->diffInSeconds($now));
        $milestone = $this->openMilestone($publication, $age);

        if ($milestone !== null || $this->periodicSnapshotDue($publication, $age)) {
            StatisticSnapshot::query()->create([
                'publication_id' => $publication->id,
                'sync_log_id' => $log?->id,
                'captured_at' => $now,
                'age_seconds' => $age,
                'milestone' => $milestone,
                ...$merged,
            ]);
        }

        $publication->forceFill(['last_metrics_at' => $now])->save();
    }

    /** La publication doit-elle être relevée maintenant (fréquence selon l'âge, ou jalon en cours) ? */
    public function isDue(Publication $publication): bool
    {
        $age = (int) max(0, $publication->published_at->diffInSeconds(now()));

        return $publication->last_metrics_at === null
            || $this->openMilestone($publication, $age) !== null
            || $publication->last_metrics_at->lte(now()->subMinutes($this->frequencyMinutes($age) - 5));
    }

    /**
     * Engagement calculé par CreatorOS (ce n'est pas une donnée plateforme) :
     * (likes + commentaires + partages + enregistrements) ÷ vues, ou ÷ portée pour Instagram.
     * Seules les interactions effectivement mesurées sont additionnées.
     *
     * @param  array<string, int|float|null>  $metrics
     */
    public function engagementRate(array $metrics, PlatformSlug $platform): ?float
    {
        $base = $platform === PlatformSlug::Instagram ? ($metrics['reach'] ?? $metrics['views']) : $metrics['views'];
        $interactions = array_filter([$metrics['likes'], $metrics['comments'], $metrics['shares'], $metrics['saves']], fn ($value): bool => $value !== null);

        if (! $base || $interactions === []) {
            return null;
        }

        return round(array_sum($interactions) / $base * 100, 4);
    }

    /** Jalon atteint, pas encore relevé et encore dans sa fenêtre de tolérance. */
    private function openMilestone(Publication $publication, int $age): ?string
    {
        $tolerance = config('creatoros.sync.milestone_tolerance');

        foreach (config('creatoros.analytics.milestones') as $milestone => $seconds) {
            if ($age >= $seconds && $age <= $seconds * (1 + $tolerance)
                && ! $publication->snapshots()->where('milestone', $milestone)->exists()) {
                return $milestone;
            }
        }

        return null;
    }

    private function periodicSnapshotDue(Publication $publication, int $age): bool
    {
        $last = $publication->snapshots()->reorder()->latest('captured_at')->value('captured_at');

        return $last === null || now()->diffInMinutes($last, true) >= $this->frequencyMinutes($age) - 5;
    }

    private function frequencyMinutes(int $ageSeconds): int
    {
        foreach (config('creatoros.sync.metrics_frequency') as $maxAgeHours => $minutes) {
            if ($ageSeconds / 3600 < $maxAgeHours) {
                return $minutes;
            }
        }

        return 43200;
    }
}
