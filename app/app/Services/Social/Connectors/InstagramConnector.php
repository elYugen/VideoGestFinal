<?php

namespace App\Services\Social\Connectors;

use App\Enums\MediaType;
use App\Enums\PlatformSlug;
use App\Models\SocialAccount;
use App\Services\Social\Data\AccountDailyMetricsData;
use App\Services\Social\Data\ProfileData;
use App\Services\Social\Data\PublicationData;
use App\Services\Social\Data\PublicationMetricsData;
use App\Services\Social\Data\TokenSet;
use App\Services\Social\Exceptions\ConnectorException;
use App\Services\Social\Exceptions\PermissionMissingException;
use App\Services\Social\Exceptions\RateLimitedException;
use App\Services\Social\Exceptions\TokenExpiredException;
use App\Services\Social\Exceptions\TransientApiException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * « API Instagram avec connexion Instagram » (graph.instagram.com), en lecture seule.
 * Nécessite un compte Créateur ou Professionnel.
 *
 * Documentation vérifiée le 2026-12-01 (developers.facebook.com/docs/instagram-platform) :
 *  - autorisation : https://www.instagram.com/oauth/authorize, code valable 1 h (suffixe « #_ » à retirer) ;
 *  - jeton court (api.instagram.com/oauth/access_token, réponse enveloppée dans data[]) échangé contre
 *    un jeton long de 60 jours (ig_exchange_token), rafraîchissable dès qu'il a 24 h (ig_refresh_token) ;
 *  - insights média (period=lifetime) : views, reach, likes, comments, shares, saved ;
 *    Reels : ig_reels_avg_watch_time, ig_reels_video_view_total_time ; impressions/plays sont dépréciés ;
 *  - insights compte : reach en série journalière (period=day), 90 jours d'historique au maximum.
 */
class InstagramConnector extends HttpConnector
{
    private const AUTHORIZE_URL = 'https://www.instagram.com/oauth/authorize';

    private const SHORT_TOKEN_URL = 'https://api.instagram.com/oauth/access_token';

    private const GRAPH = 'https://graph.instagram.com';

    /** Insights demandés pour toute publication (hors albums enfants et stories). */
    private const MEDIA_METRICS = ['views', 'reach', 'likes', 'comments', 'shares', 'saved'];

    /** Insights supplémentaires propres aux Reels (valeurs en millisecondes). */
    private const REEL_METRICS = ['ig_reels_avg_watch_time', 'ig_reels_video_view_total_time'];

    public function platform(): PlatformSlug
    {
        return PlatformSlug::Instagram;
    }

    public function requiredScopes(): array
    {
        return ['instagram_business_basic', 'instagram_business_manage_insights'];
    }

    public function authorizationUrl(string $state, string $redirectUri): string
    {
        return self::AUTHORIZE_URL.'?'.http_build_query([
            'client_id' => config('services.instagram.client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(',', $this->requiredScopes()),
            'state' => $state,
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $code, string $redirectUri): TokenSet
    {
        $short = $this->send('oauth/access_token', fn (PendingRequest $http) => $http->asForm()->post(self::SHORT_TOKEN_URL, [
            'client_id' => config('services.instagram.client_id'),
            'client_secret' => config('services.instagram.client_secret'),
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
            'code' => preg_replace('/#_$/', '', $code),
        ]));

        $grant = $short->json('data.0') ?? $short->json();

        $long = $this->send('access_token (ig_exchange_token)', fn (PendingRequest $http) => $http->get(self::GRAPH.'/access_token', [
            'grant_type' => 'ig_exchange_token',
            'client_secret' => config('services.instagram.client_secret'),
            'access_token' => $grant['access_token'],
        ]));

        $permissions = $grant['permissions'] ?? [];

        return new TokenSet(
            accessToken: $long->json('access_token'),
            expiresAt: TokenSet::expiresIn($long->json('expires_in')),
            scopes: is_array($permissions) ? $permissions : array_values(array_filter(explode(',', (string) $permissions))),
            externalUserId: isset($grant['user_id']) ? (string) $grant['user_id'] : null,
        );
    }

    /**
     * Jeton long de 60 jours, renouvelé une semaine avant l'échéance
     * (il a alors forcément plus de 24 h, condition exigée par Instagram).
     */
    public function tokenNeedsRefresh(SocialAccount $account): bool
    {
        return $account->token_expires_at !== null && $account->token_expires_at->lte(now()->addDays(7));
    }

    public function refreshToken(SocialAccount $account): TokenSet
    {
        if ($account->token_expires_at?->isPast()) {
            throw new TokenExpiredException('Le jeton Instagram a expiré : reconnecte le compte.', 'token_expired');
        }

        $response = $this->send('refresh_access_token', fn (PendingRequest $http) => $http->get(self::GRAPH.'/refresh_access_token', [
            'grant_type' => 'ig_refresh_token',
            'access_token' => $account->access_token,
        ]));

        return new TokenSet(
            accessToken: $response->json('access_token'),
            expiresAt: TokenSet::expiresIn($response->json('expires_in')),
            scopes: $account->granted_scopes ?? [],
        );
    }

    /** Aucun point de révocation documenté : l'accès se retire depuis les paramètres Instagram. */
    public function revoke(SocialAccount $account): void {}

    public function fetchProfile(SocialAccount $account): ProfileData
    {
        $user = $this->get($account, '/'.$account->external_id, [
            'fields' => 'id,username,name,profile_picture_url,followers_count,follows_count,media_count',
        ])->json();

        return new ProfileData(
            externalId: (string) $user['id'],
            username: $user['username'] ?? null,
            displayName: $user['name'] ?? null,
            avatarUrl: $user['profile_picture_url'] ?? null,
            profileUrl: isset($user['username']) ? 'https://www.instagram.com/'.$user['username'] : null,
            followers: self::int($user['followers_count'] ?? null),
            following: self::int($user['follows_count'] ?? null),
            mediaCount: self::int($user['media_count'] ?? null),
        );
    }

    public function fetchPublications(SocialAccount $account, ?CarbonImmutable $since = null): array
    {
        $publications = [];
        $query = array_filter([
            'fields' => config('creatoros.connectors.instagram.media_fields'),
            'limit' => 50,
            'since' => $since?->getTimestamp(),
            'access_token' => $account->access_token,
        ]);
        $url = $this->url('/'.$account->external_id.'/media');
        $pages = 0;

        while ($url !== null && $pages++ < config('creatoros.connectors.max_pages')) {
            $response = $this->send('instagram/media', fn (PendingRequest $http) => $http->get($url, $query));

            foreach ($response->json('data', []) as $media) {
                $publications[] = new PublicationData(
                    externalId: (string) $media['id'],
                    mediaType: match ($media['media_type'] ?? null) {
                        'VIDEO' => MediaType::Reel,
                        'IMAGE' => MediaType::Image,
                        'CAROUSEL_ALBUM' => MediaType::Carousel,
                        default => MediaType::Other,
                    },
                    publishedAt: CarbonImmutable::parse($media['timestamp']),
                    caption: $media['caption'] ?? null,
                    permalink: $media['permalink'] ?? null,
                    thumbnailUrl: $media['thumbnail_url'] ?? $media['media_url'] ?? null,
                    metrics: new PublicationMetricsData([
                        'likes' => $media['like_count'] ?? null,
                        'comments' => $media['comments_count'] ?? null,
                    ]),
                );
            }

            // L'URL « next » contient déjà tous les paramètres.
            $url = $response->json('paging.next');
            $query = [];
        }

        return $publications;
    }

    /**
     * Un appel d'insights par publication (pas d'appel groupé documenté). Une publication refusée
     * (album, trop peu de vues…) est simplement ignorée et signalée, sans faire échouer les autres.
     */
    public function fetchPublicationMetrics(SocialAccount $account, array $publications): array
    {
        $metrics = [];

        foreach ($publications as $mediaId => $mediaType) {
            $names = $mediaType === MediaType::Reel ? [...self::MEDIA_METRICS, ...self::REEL_METRICS] : self::MEDIA_METRICS;

            try {
                $data = $this->get($account, '/'.$mediaId.'/insights', ['metric' => implode(',', $names), 'period' => 'lifetime'])->json('data', []);
            } catch (ConnectorException $exception) {
                if ($exception instanceof TokenExpiredException || $exception instanceof RateLimitedException || $exception instanceof TransientApiException) {
                    throw $exception;
                }

                $this->warn("Insights indisponibles pour le média {$mediaId} : {$exception->getMessage()}");

                continue;
            }

            $values = collect($data)->mapWithKeys(fn (array $metric): array => [$metric['name'] => $metric['values'][0]['value'] ?? $metric['total_value']['value'] ?? null]);
            $avgWatch = $values['ig_reels_avg_watch_time'] ?? null;
            $totalWatch = $values['ig_reels_video_view_total_time'] ?? null;

            $metrics[(string) $mediaId] = new PublicationMetricsData([
                'views' => $values['views'] ?? null,
                'reach' => $values['reach'] ?? null,
                'likes' => $values['likes'] ?? null,
                'comments' => $values['comments'] ?? null,
                'shares' => $values['shares'] ?? null,
                'saves' => $values['saved'] ?? null,
                'avg_view_duration_seconds' => is_numeric($avgWatch) ? $avgWatch / 1000 : null,
                'watch_time_seconds' => is_numeric($totalWatch) ? $totalWatch / 1000 : null,
            ]);
        }

        return $metrics;
    }

    public function fetchAccountDailyMetrics(SocialAccount $account, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $from = $from->max(CarbonImmutable::today()->subDays(89));

        $values = $this->get($account, '/'.$account->external_id.'/insights', [
            'metric' => 'reach',
            'period' => 'day',
            'metric_type' => 'time_series',
            'since' => $from->startOfDay()->getTimestamp(),
            'until' => $to->endOfDay()->getTimestamp(),
        ])->json('data.0.values', []);

        return array_map(fn (array $value): AccountDailyMetricsData => new AccountDailyMetricsData(
            // end_time marque la fin de la journée mesurée (minuit suivant, heure du Pacifique).
            date: CarbonImmutable::parse($value['end_time'])->subDay()->toDateString(),
            reach: self::int($value['value'] ?? null),
        ), $values);
    }

    protected function guard(Response $response): void
    {
        if ($response->successful() && $response->json('error') === null) {
            return;
        }

        $code = (int) ($response->json('error.code') ?? $response->json('code') ?? $response->status());
        $message = $response->json('error.message') ?? $response->json('error_message') ?? 'Erreur Instagram';
        $type = $response->json('error.type') ?? $response->json('error_type');

        throw match (true) {
            $code === 190, $response->status() === 401 => new TokenExpiredException("Instagram : {$message}", (string) $code),
            in_array($code, [4, 17, 32, 613], true), $response->status() === 429 => new RateLimitedException("Instagram : {$message}", (string) $code),
            in_array($code, [10, 200], true) || ($code >= 200 && $code < 300) => new PermissionMissingException("Instagram : {$message}", (string) $code),
            in_array($code, [1, 2], true), $response->serverError() => new TransientApiException("Instagram : {$message}", (string) $code),
            default => new ConnectorException("Instagram : {$message}", $type ? "{$type}:{$code}" : (string) $code),
        };
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function get(SocialAccount $account, string $path, array $query): Response
    {
        return $this->send('instagram'.preg_replace('/\/\d+/', '/{id}', $path), fn (PendingRequest $http) => $http
            ->get($this->url($path), [...$query, 'access_token' => $account->access_token]));
    }

    private function url(string $path): string
    {
        return self::GRAPH.'/'.config('creatoros.connectors.instagram.graph_version').$path;
    }

    private static function int(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
