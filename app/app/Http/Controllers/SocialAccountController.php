<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\SyncLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Gestion des comptes sociaux connectés. La connexion OAuth elle-même est ajoutée
 * par chaque connecteur (Phase 4) ; ici : état des comptes et déconnexion.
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
     * Supprime les jetons de CreatorOS et conserve tout l'historique (publications, statistiques, journaux).
     */
    public function disconnect(SocialAccount $account): RedirectResponse
    {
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
