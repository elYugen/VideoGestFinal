<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\SyncJobType;
use App\Enums\SyncTrigger;
use App\Jobs\SyncAccountJob;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\SyncLog;
use App\Services\Social\ConnectorRegistry;
use App\Services\Social\Exceptions\ConnectorException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Gestion des comptes sociaux connectés : état, synchronisation manuelle et déconnexion.
 * La connexion OAuth est gérée par SocialAuthController.
 */
class SocialAccountController extends Controller
{
    public function index(): View
    {
        $platforms = SocialPlatform::query()
            ->with(['accounts' => fn ($query) => $query->latest('updated_at')])
            ->orderBy('id')
            ->get();

        $recentLogs = SyncLog::query()
            ->with('account.platform')
            ->latest('started_at')
            ->limit(5)
            ->get();

        return view('accounts.index', [
            'platforms' => $platforms,
            'recentLogs' => $recentLogs,
        ]);
    }

    /**
     * Synchronisation complète lancée à la main, exécutée juste après l'envoi de la réponse
     * (aucun worker de file d'attente nécessaire).
     */
    public function sync(SocialAccount $account): RedirectResponse
    {
        if ($account->isDemo() || $account->access_token === null) {
            return redirect()->route('accounts.index')->with('error', 'Ce compte ne peut pas être synchronisé.');
        }

        foreach ([SyncJobType::Profile, SyncJobType::Publications, SyncJobType::Metrics, SyncJobType::DailyMetrics] as $type) {
            SyncAccountJob::dispatchAfterResponse($account->id, $type, SyncTrigger::Manual);
        }

        return redirect()->route('accounts.index')->with('status', "Synchronisation de {$account->platform->name} lancée : actualise la page dans quelques instants.");
    }

    /**
     * Révoque l'accès côté plateforme quand l'API le permet, supprime les jetons de CreatorOS
     * et conserve tout l'historique (publications, statistiques, journaux).
     */
    public function disconnect(SocialAccount $account, ConnectorRegistry $connectors): RedirectResponse
    {
        if (! $account->isDemo()) {
            try {
                $connectors->for($account->platform->slug)->revoke($account);
            } catch (ConnectorException) {
                // Jeton déjà invalide : rien à révoquer, on supprime quand même nos copies.
            }
        }

        $account->update([
            'status' => AccountStatus::Disconnected,
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'refresh_token_expires_at' => null,
        ]);

        return redirect()
            ->route('accounts.index')
            ->with('status', "Compte {$account->platform->name} déconnecté. L'historique est conservé. Pense à retirer aussi l'accès depuis les paramètres de {$account->platform->name}.");
    }
}
