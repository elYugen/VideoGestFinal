<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Enums\SyncStatus;
use App\Models\SocialAccount;
use App\Models\User;
use App\Notifications\SyncAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Alerte si un compte connecté n'a eu aucune synchronisation réussie depuis trop longtemps
 * (une alerte par compte et par jour au maximum).
 */
class CheckSyncHealthCommand extends Command
{
    protected $signature = 'creatoros:health';

    protected $description = 'Signale les comptes dont la synchronisation est à l\'arrêt';

    public function handle(): int
    {
        $hours = config('creatoros.sync.stale_after_hours');
        $users = User::query()->get();

        $stale = SocialAccount::query()
            ->with('platform')
            ->whereNot(fn ($query) => $query->demo())
            ->where('status', '!=', AccountStatus::Disconnected)
            ->where('created_at', '<=', now()->subHours($hours))
            ->whereDoesntHave('syncLogs', fn ($query) => $query
                ->whereIn('status', [SyncStatus::Success, SyncStatus::Partial])
                ->where('started_at', '>=', now()->subHours($hours)))
            ->get();

        foreach ($stale as $account) {
            $alreadyAlerted = $users->contains(fn (User $user): bool => $user->notifications()
                ->where('created_at', '>=', now()->subDay())
                ->where('data->kind', 'stale')
                ->where('data->account_id', $account->id)
                ->exists());

            if (! $alreadyAlerted) {
                Notification::send($users, new SyncAlert(
                    title: "{$account->platform->name} : synchronisation à l'arrêt",
                    message: "Aucune synchronisation réussie depuis plus de {$hours} h. Vérifie la file d'attente et le planificateur.",
                    accountId: $account->id,
                    kind: 'stale',
                ));
            }
        }

        $this->components->info($stale->isEmpty() ? 'Toutes les synchronisations sont à jour.' : $stale->count().' compte(s) à l\'arrêt signalé(s).');

        return self::SUCCESS;
    }
}
