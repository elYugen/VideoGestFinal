<?php

namespace App\Services\Social\Contracts;

use App\Enums\MediaType;
use App\Enums\PlatformSlug;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use App\Services\Social\Data\AccountDailyMetricsData;
use App\Services\Social\Data\ProfileData;
use App\Services\Social\Data\PublicationData;
use App\Services\Social\Data\PublicationMetricsData;
use App\Services\Social\Data\TokenSet;
use Carbon\CarbonImmutable;

/**
 * Connecteur d'une plateforme, en LECTURE SEULE : aucune méthode de publication n'existe ni n'existera.
 * Les connecteurs n'écrivent jamais en base (sauf le journal des appels) : l'enregistrement
 * des données est fait par AccountSynchronizer.
 */
interface SocialConnector
{
    public function platform(): PlatformSlug;

    /**
     * Scopes demandés, tous en lecture seule.
     *
     * @return list<string>
     */
    public function requiredScopes(): array;

    /** Journalise les appels (nombre, réponses brutes sans jetons) dans ce journal de synchronisation. */
    public function withLog(?SyncLog $log): static;

    /** Nombre d'appels HTTP effectués depuis le dernier withLog(). */
    public function apiCalls(): int;

    /**
     * Avertissements non bloquants (métrique refusée pour un média, données différées…).
     *
     * @return list<string>
     */
    public function warnings(): array;

    public function authorizationUrl(string $state, string $redirectUri): string;

    public function exchangeCode(string $code, string $redirectUri): TokenSet;

    public function tokenNeedsRefresh(SocialAccount $account): bool;

    public function refreshToken(SocialAccount $account): TokenSet;

    /** Révocation côté plateforme, quand l'API le permet. */
    public function revoke(SocialAccount $account): void;

    public function fetchProfile(SocialAccount $account): ProfileData;

    /**
     * Publications, de la plus récente à la plus ancienne, jusqu'à `$since` (toutes si NULL, dans la limite configurée).
     *
     * @return list<PublicationData>
     */
    public function fetchPublications(SocialAccount $account, ?CarbonImmutable $since = null): array;

    /**
     * @param  array<string, MediaType>  $publications  external_id => type de média
     * @return array<string, PublicationMetricsData> indexé par external_id
     */
    public function fetchPublicationMetrics(SocialAccount $account, array $publications): array;

    /**
     * @return list<AccountDailyMetricsData> (vide si la plateforme ne fournit pas de série journalière)
     */
    public function fetchAccountDailyMetrics(SocialAccount $account, CarbonImmutable $from, CarbonImmutable $to): array;
}
