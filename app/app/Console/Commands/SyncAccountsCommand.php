<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Enums\SyncJobType;
use App\Enums\SyncTrigger;
use App\Jobs\SyncAccountJob;
use App\Models\SocialAccount;
use App\Services\Social\ConnectorRegistry;
use Illuminate\Console\Command;

/**
 * Lance les synchronisations des comptes connectés (appelée par le planificateur).
 */
class SyncAccountsCommand extends Command
{
    protected $signature = 'creatoros:sync
        {type=all : profile, publications, metrics, daily_metrics, token_refresh ou all}
        {--account= : Identifiant d\'un compte précis}
        {--now : Exécute immédiatement, sans passer par la file d\'attente}';

    protected $description = 'Synchronise les comptes connectés (lecture seule)';

    /** Ordre d'une synchronisation complète. */
    private const FULL = [
        SyncJobType::Profile,
        SyncJobType::Publications,
        SyncJobType::Metrics,
        SyncJobType::DailyMetrics,
    ];

    public function handle(ConnectorRegistry $registry): int
    {
        $type = $this->argument('type');
        $types = $type === 'all' ? self::FULL : [SyncJobType::tryFrom($type)];

        if (in_array(null, $types, true)) {
            $this->components->error("Type inconnu : {$type}");

            return self::INVALID;
        }

        $accounts = SocialAccount::query()
            ->with('platform')
            ->whereNot(fn ($query) => $query->demo())
            ->where('status', '!=', AccountStatus::Disconnected)
            ->whereNotNull('access_token')
            ->when($this->option('account'), fn ($query, $id) => $query->whereKey($id))
            ->get()
            ->filter(fn (SocialAccount $account): bool => $account->platform->slug->isConfigured())
            // Renouvellement : uniquement les jetons proches de l'expiration (pas de journal inutile).
            ->when($types === [SyncJobType::TokenRefresh], fn ($accounts) => $accounts->filter(
                fn (SocialAccount $account): bool => $registry->for($account->platform->slug)->tokenNeedsRefresh($account),
            ));

        $trigger = $this->option('account') ? SyncTrigger::Manual : SyncTrigger::Scheduled;

        foreach ($accounts as $account) {
            foreach ($types as $jobType) {
                $job = new SyncAccountJob($account->id, $jobType, $trigger);
                $this->option('now') ? dispatch_sync($job) : dispatch($job);
            }
        }

        $this->components->info($accounts->count().' compte(s) · '.implode(', ', array_map(fn (SyncJobType $jobType): string => $jobType->label(), $types)));

        return self::SUCCESS;
    }
}
