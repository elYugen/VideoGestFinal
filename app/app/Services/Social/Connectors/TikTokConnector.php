<?php

namespace App\Services\Social\Connectors;

use App\Enums\MediaType;
use App\Enums\PlatformSlug;
use App\Models\SocialAccount;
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
 * TikTok Login Kit (Web) + Display API v2, en lecture seule : données PUBLIQUES du compte uniquement
 * (pas de durée de visionnage, ni de portée, ni de série journalière).
 *
 * Documentation vérifiée le 2026-12-01 (developers.tiktok.com) :
 *  - autorisation : https://www.tiktok.com/v2/auth/authorize/ (scopes séparés par des virgules) ;
 *  - jetons : POST /v2/oauth/token/ (form-urlencoded). Jeton d'accès 2 h, refresh token 180 jours,
 *    renouvelé à chaque rafraîchissement (l'ancien cesse de fonctionner) ;
 *  - /v2/user/info/ (champs selon les scopes), /v2/video/list/ (max_count ≤ 20, vidéos publiques),
 *    /v2/video/query/ (≤ 20 identifiants par requête) ;
 *  - erreurs : enveloppe error.code (« ok » en cas de succès).
 */
class TikTokConnector extends HttpConnector
{
    private const AUTHORIZE_URL = 'https://www.tiktok.com/v2/auth/authorize/';

    private const API = 'https://open.tiktokapis.com/v2';

    private const VIDEO_FIELDS = 'id,create_time,title,video_description,duration,cover_image_url,share_url,view_count,like_count,comment_count,share_count';

    /** Champs du profil et scope requis pour chacun. */
    private const PROFILE_FIELDS = [
        'user.info.basic' => ['open_id', 'avatar_url', 'display_name'],
        'user.info.profile' => ['username', 'profile_deep_link'],
        'user.info.stats' => ['follower_count', 'following_count', 'likes_count', 'video_count'],
    ];

    public function platform(): PlatformSlug
    {
        return PlatformSlug::TikTok;
    }

    public function requiredScopes(): array
    {
        return ['user.info.basic', 'user.info.profile', 'user.info.stats', 'video.list'];
    }

    public function authorizationUrl(string $state, string $redirectUri): string
    {
        return self::AUTHORIZE_URL.'?'.http_build_query([
            'client_key' => config('services.tiktok.client_id'),
            'response_type' => 'code',
            'scope' => implode(',', $this->requiredScopes()),
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $code, string $redirectUri): TokenSet
    {
        return $this->tokens([
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
        ]);
    }

    public function tokenNeedsRefresh(SocialAccount $account): bool
    {
        return $account->token_expires_at === null || $account->token_expires_at->lte(now()->addMinutes(15));
    }

    public function refreshToken(SocialAccount $account): TokenSet
    {
        if ($account->refresh_token === null || $account->refresh_token_expires_at?->isPast()) {
            throw new TokenExpiredException('Le refresh token TikTok a expiré : reconnecte le compte.', 'refresh_expired');
        }

        return $this->tokens([
            'grant_type' => 'refresh_token',
            'refresh_token' => $account->refresh_token,
        ]);
    }

    public function revoke(SocialAccount $account): void
    {
        if ($account->access_token !== null) {
            $this->send('oauth/revoke', fn (PendingRequest $http) => $http->asForm()->post(self::API.'/oauth/revoke/', [
                'client_key' => config('services.tiktok.client_id'),
                'client_secret' => config('services.tiktok.client_secret'),
                'token' => $account->access_token,
            ]));
        }
    }

    public function fetchProfile(SocialAccount $account): ProfileData
    {
        $granted = $account->granted_scopes ?: $this->requiredScopes();
        $fields = collect(self::PROFILE_FIELDS)
            ->filter(fn (array $fields, string $scope): bool => in_array($scope, $granted, true))
            ->flatten()
            ->implode(',');

        $data = $this->send('user/info', fn (PendingRequest $http) => $http
            ->withToken($account->access_token)
            ->get(self::API.'/user/info/', ['fields' => $fields]))->json('data');

        // La documentation montre l'objet sous data.user ; on accepte aussi data directement.
        $user = $data['user'] ?? $data ?? [];

        return new ProfileData(
            externalId: (string) $user['open_id'],
            username: $user['username'] ?? null,
            displayName: $user['display_name'] ?? null,
            avatarUrl: $user['avatar_url'] ?? null,
            profileUrl: $user['profile_deep_link'] ?? (isset($user['username']) ? 'https://www.tiktok.com/@'.$user['username'] : null),
            followers: self::int($user['follower_count'] ?? null),
            following: self::int($user['following_count'] ?? null),
            mediaCount: self::int($user['video_count'] ?? null),
            totalLikes: self::int($user['likes_count'] ?? null),
        );
    }

    public function fetchPublications(SocialAccount $account, ?CarbonImmutable $since = null): array
    {
        $publications = [];
        $cursor = null;
        $pages = 0;

        do {
            $data = $this->post($account, '/video/list/', array_filter(['max_count' => 20, 'cursor' => $cursor]))->json('data', []);

            foreach ($data['videos'] ?? [] as $video) {
                $publishedAt = CarbonImmutable::createFromTimestampUTC((int) $video['create_time']);

                if ($since !== null && $publishedAt->lt($since)) {
                    break 2;
                }

                $publications[] = new PublicationData(
                    externalId: (string) $video['id'],
                    mediaType: MediaType::Video,
                    publishedAt: $publishedAt,
                    title: $video['title'] ?? null,
                    caption: $video['video_description'] ?? null,
                    permalink: $video['share_url'] ?? null,
                    thumbnailUrl: $video['cover_image_url'] ?? null,
                    durationSeconds: self::int($video['duration'] ?? null),
                    metrics: $this->metrics($video),
                );
            }

            $cursor = $data['cursor'] ?? null;
        } while (($data['has_more'] ?? false) && $cursor !== null && ++$pages < config('creatoros.connectors.max_pages'));

        return $publications;
    }

    public function fetchPublicationMetrics(SocialAccount $account, array $publications): array
    {
        $metrics = [];

        foreach (array_chunk(array_keys($publications), 20) as $chunk) {
            $videos = $this->post($account, '/video/query/', ['filters' => ['video_ids' => array_map('strval', $chunk)]], 'id,view_count,like_count,comment_count,share_count')
                ->json('data.videos', []);

            foreach ($videos as $video) {
                $metrics[(string) $video['id']] = $this->metrics($video);
            }
        }

        return $metrics;
    }

    /** La Display API ne fournit aucune série journalière : elle est reconstruite à partir de nos relevés. */
    public function fetchAccountDailyMetrics(SocialAccount $account, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return [];
    }

    protected function guard(Response $response): void
    {
        $code = $response->json('error.code') ?? $response->json('error');

        if ($response->successful() && in_array($code, [null, 'ok'], true)) {
            return;
        }

        $code = is_string($code) ? $code : 'http_'.$response->status();
        $message = $response->json('error.message') ?: $response->json('error_description') ?: 'Erreur TikTok';

        throw match (true) {
            in_array($code, ['access_token_invalid', 'invalid_grant'], true) => new TokenExpiredException("TikTok : {$message}", $code),
            in_array($code, ['scope_not_authorized', 'scope_permission_missed'], true) => new PermissionMissingException("TikTok : {$message}", $code),
            $code === 'rate_limit_exceeded', $response->status() === 429 => new RateLimitedException("TikTok : {$message}", $code),
            $code === 'internal_error', $response->serverError() => new TransientApiException("TikTok : {$message}", $code),
            default => new ConnectorException("TikTok : {$message}", $code),
        };
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function post(SocialAccount $account, string $path, array $body, string $fields = self::VIDEO_FIELDS): Response
    {
        return $this->send('tiktok'.$path, fn (PendingRequest $http) => $http
            ->withToken($account->access_token)
            ->withQueryParameters(['fields' => $fields])
            ->post(self::API.$path, $body));
    }

    /**
     * @param  array<string, string>  $params
     */
    private function tokens(array $params): TokenSet
    {
        $response = $this->send('oauth/token', fn (PendingRequest $http) => $http->asForm()->post(self::API.'/oauth/token/', [
            'client_key' => config('services.tiktok.client_id'),
            'client_secret' => config('services.tiktok.client_secret'),
            ...$params,
        ]));

        return new TokenSet(
            accessToken: $response->json('access_token'),
            refreshToken: $response->json('refresh_token'),
            expiresAt: TokenSet::expiresIn($response->json('expires_in')),
            refreshExpiresAt: TokenSet::expiresIn($response->json('refresh_expires_in')),
            scopes: array_values(array_filter(explode(',', (string) $response->json('scope')))),
            externalUserId: $response->json('open_id'),
        );
    }

    /**
     * @param  array<string, mixed>  $video
     */
    private function metrics(array $video): PublicationMetricsData
    {
        return new PublicationMetricsData([
            'views' => $video['view_count'] ?? null,
            'likes' => $video['like_count'] ?? null,
            'comments' => $video['comment_count'] ?? null,
            'shares' => $video['share_count'] ?? null,
        ]);
    }

    private static function int(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
