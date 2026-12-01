<?php

namespace App\Jobs;

use App\Enums\SyncJobType;
use App\Enums\SyncTrigger;
use App\Models\SocialAccount;
use App\Services\Social\AccountSynchronizer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Une synchronisation d'un compte. Unique par compte et par type : deux relevés identiques
 * ne tournent jamais en parallèle. Les erreurs sont journalisées par le synchroniseur (pas de nouvelle
 * tentative automatique : la tâche planifiée suivante s'en charge).
 */
class SyncAccountJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public int $uniqueFor = 900;

    public function __construct(
        public readonly int $accountId,
        public readonly SyncJobType $type,
        public readonly SyncTrigger $trigger = SyncTrigger::Scheduled,
    ) {}

    public function uniqueId(): string
    {
        return $this->accountId.'-'.$this->type->value;
    }

    public function handle(AccountSynchronizer $synchronizer): void
    {
        $account = SocialAccount::query()->with('platform')->find($this->accountId);

        if ($account !== null && $account->access_token !== null && ! $account->isDemo()) {
            $synchronizer->run($account, $this->type, $this->trigger);
        }
    }
}
