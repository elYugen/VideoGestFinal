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
use App\Services\Social\Exceptions\QuotaExceededException;
use App\Services\Social\Exceptions\RateLimitedException;
use App\Services\Social\Exceptions\TokenExpiredException;
use App\Services\Social\Exceptions\TransientApiException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * YouTube Data API v3 + YouTube Analytics API v2, en lecture seule.
 *
 * Documentation vérifiée le 2026-12-01 :
 *  - OAuth : https://developers.google.com/identity/protocols/oauth2/web-server
 *  - channels / playlistItems / videos (1 unité de quota par appel ; search.list, 100 unités, n'est jamais utilisé)
 *  - Analytics : https://developers.google.com/youtube/analytics/reference/reports/query
 *    (« top videos » : dimension video + sort obligatoires, maxResults ≤ 200 ; données différées).
 */
class YouTubeConnector extends HttpConnector
{
    private const AUTHORIZE_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';

    private const DATA_API = 'https://www.googleapis.com/youtube/v3';

    private const ANALYTICS_API = 'https://youtubeanalytics.googleapis.com/v2/reports';

    /** Les vidéos YouTube les plus anciennes datent de 2005 : borne basse des rapports « depuis toujours ». */
    private const ANALYTICS_EPOCH = '2005-04-01';

    public function platform(): PlatformSlug
    {
        return PlatformSlug::YouTube;
    }

    public function requiredScopes(): array
    {
        return [
            'https://www.googleapis.com/auth/youtube.readonly',
            'https://www.googleapis.com/auth/yt-analytics.readonly',
        ];
    }

    public function authorizationUrl(string $state, string $redirectUri): string
    {
        return self::AUTHORIZE_URL.'?'.http_build_query([
            'client_id' => config('services.youtube.client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', $this->requiredScopes()),
            'access_type' => 'offline',
            // Force l'écran de consentement : Google ne renvoie le refresh_token qu'à la première autorisation.
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $code, string $redirectUri): TokenSet
    {
        return $this->tokens($this->send('oauth2/token', fn (PendingRequest $http) => $http->asForm()->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => config('services.youtube.client_id'),
            'client_secret' => config('services.youtube.client_secret'),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ])));
    }

    public function tokenNeedsRefresh(SocialAccount $account): bool
    {
        return $account->token_expires_at === null || $account->token_expires_at->lte(now()->addMinutes(10));
    }

    public function refreshToken(SocialAccount $account): TokenSet
    {
        if ($account->refresh_token === null) {
            throw new TokenExpiredException('Aucun refresh token enregistré : reconnecte le compte YouTube.', 'no_refresh_token');
        }

        return $this->tokens($this->send('oauth2/token (refresh)', fn (PendingRequest $http) => $http->asForm()->post(self::TOKEN_URL, [
            'client_id' => config('services.youtube.client_id'),
            'client_secret' => config('services.youtube.client_secret'),
            'refresh_token' => $account->refresh_token,
            'grant_type' => 'refresh_token',
        ])));
    }

    public function revoke(SocialAccount $account): void
    {
        $token = $account->refresh_token ?? $account->access_token;

        if ($token !== null) {
            $this->send('oauth2/revoke', fn (PendingRequest $http) => $http->asForm()->post(self::REVOKE_URL, ['token' => $token]));
        }
    }

    public function fetchProfile(SocialAccount $account): ProfileData
    {
        $channel = $this->get($account, '/channels', ['part' => 'snippet,statistics,contentDetails', 'mine' => 'true'])->json('items.0');

        if (! is_array($channel)) {
            throw new ConnectorException('Aucune chaîne YouTube n\'est associée à ce compte Google.', 'no_channel');
        }

        $statistics = $channel['statistics'] ?? [];
        $customUrl = $channel['snippet']['customUrl'] ?? null;

        return new ProfileData(
            externalId: $channel['id'],
            username: $customUrl !== null ? ltrim($customUrl, '@') : null,
            displayName: $channel['snippet']['title'] ?? null,
            avatarUrl: $channel['snippet']['thumbnails']['default']['url'] ?? null,
            profileUrl: 'https://www.youtube.com/channel/'.$channel['id'],
            // Nombre masqué par le créateur : non disponible plutôt qu'un faux zéro. Arrondi à 3 chiffres par YouTube.
            followers: ($statistics['hiddenSubscriberCount'] ?? false) ? null : self::int($statistics['subscriberCount'] ?? null),
            mediaCount: self::int($statistics['videoCount'] ?? null),
            totalViews: self::int($statistics['viewCount'] ?? null),
            extra: ['uploads_playlist' => $channel['contentDetails']['relatedPlaylists']['uploads'] ?? null],
        );
    }

    public function fetchPublications(SocialAccount $account, ?CarbonImmutable $since = null): array
    {
        $playlist = $account->capabilities['uploads_playlist'] ?? $this->fetchProfile($account)->extra['uploads_playlist'];
        $videoIds = [];
        $pageToken = null;
        $pages = 0;

        do {
            $response = $this->get($account, '/playlistItems', array_filter([
                'part' => 'contentDetails',
                'playlistId' => $playlist,
                'maxResults' => 50,
                'pageToken' => $pageToken,
            ]));

            foreach ($response->json('items', []) as $item) {
                $publishedAt = $item['contentDetails']['videoPublishedAt'] ?? null;

                if ($since !== null && $publishedAt !== null && CarbonImmutable::parse($publishedAt)->lt($since)) {
                    break 2;
                }

                $videoIds[] = $item['contentDetails']['videoId'];
            }

            $pageToken = $response->json('nextPageToken');
        } while ($pageToken !== null && ++$pages < config('creatoros.connectors.max_pages'));

        $publications = [];

        foreach (array_chunk($videoIds, 50) as $chunk) {
            foreach ($this->videos($account, $chunk, 'snippet,contentDetails,statistics,status') as $video) {
                // Une vidéo privée n'est pas publiée : elle n'a pas sa place dans les statistiques.
                if (($video['status']['privacyStatus'] ?? null) === 'private') {
                    continue;
                }

                $publications[] = new PublicationData(
                    externalId: $video['id'],
                    mediaType: MediaType::Video,
                    publishedAt: CarbonImmutable::parse($video['snippet']['publishedAt']),
                    title: $video['snippet']['title'] ?? null,
                    caption: $video['snippet']['description'] ?? null,
                    permalink: 'https://www.youtube.com/watch?v='.$video['id'],
                    thumbnailUrl: $video['snippet']['thumbnails']['high']['url'] ?? $video['snippet']['thumbnails']['default']['url'] ?? null,
                    durationSeconds: self::isoDuration($video['contentDetails']['duration'] ?? null),
                    metrics: $this->dataApiMetrics($video),
                );
            }
        }

        return $publications;
    }

    public function fetchPublicationMetrics(SocialAccount $account, array $publications): array
    {
        $metrics = [];

        foreach (array_chunk(array_keys($publications), 50) as $chunk) {
            foreach ($this->videos($account, $chunk, 'statistics') as $video) {
                $metrics[$video['id']] = $this->dataApiMetrics($video);
            }
        }

        foreach (array_chunk(array_keys($publications), 200) as $chunk) {
            foreach ($this->analyticsByVideo($account, $chunk) as $videoId => $analytics) {
                $metrics[$videoId] = ($metrics[$videoId] ?? new PublicationMetricsData)->merge($analytics);
            }
        }

        return $metrics;
    }

    public function fetchAccountDailyMetrics(SocialAccount $account, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = $this->report($account, [
            'startDate' => $from->toDateString(),
            'endDate' => $to->toDateString(),
            'metrics' => 'views,estimatedMinutesWatched,subscribersGained,subscribersLost',
            'dimensions' => 'day',
            'sort' => 'day',
        ]);

        return array_map(fn (array $row): AccountDailyMetricsData => new AccountDailyMetricsData(
            date: $row['day'],
            views: self::int($row['views'] ?? null),
            watchTimeMinutes: self::int($row['estimatedMinutesWatched'] ?? null),
            subscribersGained: self::int($row['subscribersGained'] ?? null),
            subscribersLost: self::int($row['subscribersLost'] ?? null),
        ), $rows);
    }

    protected function guard(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $reason = $response->json('error.errors.0.reason') ?? $response->json('error');
        $reason = is_string($reason) ? $reason : 'http_'.$response->status();
        $message = $response->json('error.message') ?? $response->json('error_description') ?? 'Erreur YouTube';

        throw match (true) {
            $response->status() === 401, $reason === 'invalid_grant' => new TokenExpiredException("YouTube : {$message}", $reason),
            in_array($reason, ['quotaExceeded', 'dailyLimitExceeded'], true) => new QuotaExceededException("YouTube : {$message}", $reason),
            in_array($reason, ['rateLimitExceeded', 'userRateLimitExceeded'], true), $response->status() === 429 => new RateLimitedException("YouTube : {$message}", $reason),
            $response->status() === 403 => new PermissionMissingException("YouTube : {$message}", $reason),
            $response->serverError() => new TransientApiException("YouTube : {$message}", $reason),
            default => new ConnectorException("YouTube : {$message}", $reason),
        };
    }

    /**
     * @param  list<string>  $ids
     * @return list<array<string, mixed>>
     */
    private function videos(SocialAccount $account, array $ids, string $parts): array
    {
        return $this->get($account, '/videos', ['part' => $parts, 'id' => implode(',', $ids)])->json('items', []);
    }

    /**
     * Métriques « tout temps » de YouTube Analytics (différées de 24 à 72 h). En cas de refus
     * (permission Analytics non accordée), on garde les métriques de la Data API et on le signale.
     *
     * @param  list<string>  $videoIds
     * @return array<string, PublicationMetricsData>
     */
    private function analyticsByVideo(SocialAccount $account, array $videoIds): array
    {
        try {
            $rows = $this->report($account, [
                'startDate' => self::ANALYTICS_EPOCH,
                'endDate' => CarbonImmutable::today()->toDateString(),
                'metrics' => 'views,estimatedMinutesWatched,averageViewDuration,averageViewPercentage,subscribersGained,shares',
                'dimensions' => 'video',
                'filters' => 'video=='.implode(',', $videoIds),
                'sort' => '-views',
                'maxResults' => 200,
            ]);
        } catch (PermissionMissingException $exception) {
            $this->warn('YouTube Analytics refusé ('.$exception->getMessage().') : durée de visionnage et partages indisponibles.');

            return [];
        }

        $metrics = [];

        foreach ($rows as $row) {
            $minutes = $row['estimatedMinutesWatched'] ?? null;

            $metrics[$row['video']] = new PublicationMetricsData([
                'shares' => $row['shares'] ?? null,
                'watch_time_seconds' => is_numeric($minutes) ? $minutes * 60 : null,
                'avg_view_duration_seconds' => $row['averageViewDuration'] ?? null,
                'avg_view_percentage' => $row['averageViewPercentage'] ?? null,
                'subscribers_gained' => $row['subscribersGained'] ?? null,
            ]);
        }

        return $metrics;
    }

    /**
     * Requête YouTube Analytics, lignes converties en tableaux associatifs (columnHeaders → valeurs).
     *
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function report(SocialAccount $account, array $query): array
    {
        $response = $this->send('analytics/reports', fn (PendingRequest $http) => $http
            ->withToken($account->access_token)
            ->get(self::ANALYTICS_API, ['ids' => 'channel==MINE', ...$query]));

        $columns = array_column($response->json('columnHeaders', []), 'name');

        return array_map(fn (array $row): array => array_combine($columns, $row), $response->json('rows') ?? []);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function get(SocialAccount $account, string $path, array $query): Response
    {
        return $this->send('youtube/v3'.$path, fn (PendingRequest $http) => $http
            ->withToken($account->access_token)
            ->get(self::DATA_API.$path, $query));
    }

    /**
     * @param  array<string, mixed>  $video
     */
    private function dataApiMetrics(array $video): PublicationMetricsData
    {
        $statistics = $video['statistics'] ?? [];

        return new PublicationMetricsData([
            'views' => $statistics['viewCount'] ?? null,
            'likes' => $statistics['likeCount'] ?? null,
            'comments' => $statistics['commentCount'] ?? null,
        ]);
    }

    private function tokens(Response $response): TokenSet
    {
        return new TokenSet(
            accessToken: $response->json('access_token'),
            refreshToken: $response->json('refresh_token'),
            expiresAt: TokenSet::expiresIn($response->json('expires_in')),
            refreshExpiresAt: TokenSet::expiresIn($response->json('refresh_token_expires_in')),
            scopes: array_values(array_filter(explode(' ', (string) $response->json('scope')))),
        );
    }

    private static function int(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
