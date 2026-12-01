<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\PlatformSlug;
use App\Enums\SyncJobType;
use App\Enums\SyncTrigger;
use App\Jobs\SyncAccountJob;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Services\Social\AccountSynchronizer;
use App\Services\Social\ConnectorRegistry;
use App\Services\Social\Exceptions\ConnectorException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Connexion OAuth d'un compte (lecture seule). Le paramètre `state` est vérifié (anti-CSRF) et les
 * permissions réellement accordées sont comparées à celles demandées.
 */
class SocialAuthController extends Controller
{
    public function __construct(
        private readonly ConnectorRegistry $connectors,
        private readonly AccountSynchronizer $synchronizer,
    ) {}

    public function redirect(Request $request, PlatformSlug $platform): RedirectResponse
    {
        if (! $platform->isConfigured()) {
            return $this->back("Renseigne d'abord ".implode(' et ', $platform->envKeys()).' dans le fichier .env.', 'error');
        }

        if (SocialAccount::query()->demo()->exists()) {
            return $this->back('Supprime d\'abord les données de démonstration (php artisan creatoros:demo --remove) : elles ne sont jamais mélangées aux vrais comptes.', 'error');
        }

        $state = Str::random(40);
        $request->session()->put($this->stateKey($platform), $state);

        return redirect()->away($this->connectors->for($platform)->authorizationUrl($state, $this->redirectUri($platform)));
    }

    public function callback(Request $request, PlatformSlug $platform): RedirectResponse
    {
        $expected = $request->session()->pull($this->stateKey($platform));

        if (! is_string($expected) || ! hash_equals($expected, (string) $request->query('state'))) {
            return $this->back('La connexion a expiré ou n\'a pas été demandée depuis CreatorOS. Recommence.', 'error');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->back("Connexion {$platform->label()} annulée : ".($request->query('error_description') ?? $request->query('error') ?? 'aucun code reçu').'.', 'error');
        }

        $connector = $this->connectors->for($platform);

        try {
            $tokens = $connector->exchangeCode((string) $request->query('code'), $this->redirectUri($platform));

            $account = new SocialAccount(['external_id' => $tokens->externalUserId ?? 'pending']);
            $account->setRelation('platform', SocialPlatform::query()->where('slug', $platform)->firstOrFail());
            $this->synchronizer->applyTokens($account, $tokens);
            $profile = $connector->fetchProfile($account);
        } catch (ConnectorException $exception) {
            return $this->back("Connexion {$platform->label()} impossible : {$exception->getMessage()}", 'error');
        }

        $missing = $tokens->scopes === [] ? [] : array_values(array_diff($connector->requiredScopes(), $tokens->scopes));

        $saved = DB::transaction(function () use ($account, $profile, $missing): SocialAccount {
            $saved = SocialAccount::query()->firstOrNew([
                'social_platform_id' => $account->platform->id,
                'external_id' => $profile->externalId,
            ]);

            $saved->forceFill([
                ...$account->only(['access_token', 'refresh_token', 'token_expires_at', 'refresh_token_expires_at', 'granted_scopes']),
                'status' => $missing === [] ? AccountStatus::Connected : AccountStatus::PermissionMissing,
            ])->save();
            $saved->setRelation('platform', $account->platform);

            $this->synchronizer->applyProfile($saved, $profile);

            return $saved;
        });

        foreach ([SyncJobType::Publications, SyncJobType::Metrics, SyncJobType::DailyMetrics] as $type) {
            SyncAccountJob::dispatchAfterResponse($saved->id, $type, SyncTrigger::Manual);
        }

        return $missing === []
            ? $this->back("Compte {$platform->label()} connecté. Première synchronisation en cours : actualise la page dans un instant.")
            : $this->back("Compte {$platform->label()} connecté, mais ces permissions ont été refusées : ".implode(', ', $missing).'. Les métriques concernées resteront indisponibles.', 'error');
    }

    /**
     * URI de rappel : celle du .env si renseignée (adresse Tailscale en HTTPS), sinon déduite de APP_URL.
     */
    private function redirectUri(PlatformSlug $platform): string
    {
        return config("services.{$platform->value}.redirect") ?: route('accounts.callback', $platform);
    }

    private function stateKey(PlatformSlug $platform): string
    {
        return "oauth_state.{$platform->value}";
    }

    private function back(string $message, string $key = 'status'): RedirectResponse
    {
        return redirect()->route('accounts.index')->with($key, $message);
    }
}
