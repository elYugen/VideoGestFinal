<?php

namespace Tests\Feature\Connectors;

use App\Enums\MediaType;
use App\Enums\PlatformSlug;
use App\Enums\SyncJobType;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\ApiRawPayload;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use App\Services\Social\Connectors\YouTubeConnector;
use App\Services\Social\Exceptions\QuotaExceededException;
use App\Services\Social\Exceptions\TokenExpiredException;
use Carbon\CarbonImmutable;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YouTubeConnectorTest extends TestCase
{
    use RefreshDatabase;

    private SocialAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.youtube.client_id' => 'client-id', 'services.youtube.client_secret' => 'client-secret']);
        $this->seed(SocialPlatformSeeder::class);
        $this->account = SocialAccount::factory()->forPlatform(PlatformSlug::YouTube)->create([
            'access_token' => 'yt-access',
            'capabilities' => ['uploads_playlist' => 'UU123'],
        ]);
        Http::preventStrayRequests();
    }

    public function test_authorization_url_requests_offline_read_only_access(): void
    {
        $url = (new YouTubeConnector)->authorizationUrl('state-123', 'https://macmini.ts.net/comptes/youtube/retour');

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('offline', $query['access_type']);
        $this->assertSame('consent', $query['prompt']);
        $this->assertSame('state-123', $query['state']);
        $this->assertSame('https://www.googleapis.com/auth/youtube.readonly https://www.googleapis.com/auth/yt-analytics.readonly', $query['scope']);
        $this->assertStringNotContainsString('upload', $url);
    }

    public function test_code_exchange_reads_tokens_and_granted_scopes(): void
    {
        Http::fake(['oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'new-access', 'expires_in' => 3599, 'refresh_token' => 'new-refresh',
            'scope' => 'https://www.googleapis.com/auth/youtube.readonly', 'token_type' => 'Bearer',
        ])]);

        $tokens = (new YouTubeConnector)->exchangeCode('auth-code', 'https://example.test/retour');

        $this->assertSame('new-access', $tokens->accessToken);
        $this->assertSame('new-refresh', $tokens->refreshToken);
        $this->assertSame(['https://www.googleapis.com/auth/youtube.readonly'], $tokens->scopes);
        $this->assertEqualsWithDelta(now()->addSeconds(3599)->getTimestamp(), $tokens->expiresAt->getTimestamp(), 5);
        Http::assertSent(fn (Request $request): bool => $request['grant_type'] === 'authorization_code' && $request['code'] === 'auth-code');
    }

    public function test_profile_hides_a_masked_subscriber_count_instead_of_returning_zero(): void
    {
        Http::fake(['www.googleapis.com/youtube/v3/channels*' => Http::response(['items' => [[
            'id' => 'UCabc',
            'snippet' => ['title' => 'Ma chaîne', 'customUrl' => '@machaine', 'thumbnails' => ['default' => ['url' => 'https://yt/avatar.jpg']]],
            'statistics' => ['viewCount' => '12345', 'subscriberCount' => '0', 'hiddenSubscriberCount' => true, 'videoCount' => '42'],
            'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UUabc']],
        ]]])]);

        $profile = (new YouTubeConnector)->fetchProfile($this->account);

        $this->assertSame('UCabc', $profile->externalId);
        $this->assertSame('machaine', $profile->username);
        $this->assertNull($profile->followers);
        $this->assertSame(12345, $profile->totalViews);
        $this->assertSame('UUabc', $profile->extra['uploads_playlist']);
    }

    public function test_publications_skip_private_videos_and_stop_at_the_since_date(): void
    {
        Http::fake([
            'www.googleapis.com/youtube/v3/playlistItems*' => Http::response(['items' => [
                ['contentDetails' => ['videoId' => 'v1', 'videoPublishedAt' => '2026-11-30T18:00:00Z']],
                ['contentDetails' => ['videoId' => 'v2', 'videoPublishedAt' => '2026-11-29T18:00:00Z']],
                ['contentDetails' => ['videoId' => 'old', 'videoPublishedAt' => '2026-10-01T18:00:00Z']],
            ], 'nextPageToken' => 'never-used']),
            'www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => [
                $this->video('v1', 'public', ['viewCount' => '1500', 'likeCount' => '120', 'commentCount' => '9']),
                $this->video('v2', 'private', ['viewCount' => '3']),
            ]]),
        ]);

        $publications = (new YouTubeConnector)->fetchPublications($this->account, CarbonImmutable::parse('2026-11-01'));

        $this->assertCount(1, $publications);
        $this->assertSame('v1', $publications[0]->externalId);
        $this->assertSame(482, $publications[0]->durationSeconds);
        $this->assertSame(1500, $publications[0]->metrics->values['views']);
        $this->assertNull($publications[0]->metrics->values['shares']);
        Http::assertSentCount(2);
    }

    public function test_metrics_merge_data_api_and_delayed_analytics(): void
    {
        Http::fake([
            'www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => [$this->video('v1', 'public', ['viewCount' => '2000', 'likeCount' => '150', 'commentCount' => '12'])]]),
            'youtubeanalytics.googleapis.com/*' => Http::response([
                'columnHeaders' => [['name' => 'video'], ['name' => 'views'], ['name' => 'estimatedMinutesWatched'], ['name' => 'averageViewDuration'], ['name' => 'averageViewPercentage'], ['name' => 'subscribersGained'], ['name' => 'shares']],
                'rows' => [['v1', 1800, 300, 95, 41.5, 7, 22]],
            ]),
        ]);

        $metrics = (new YouTubeConnector)->fetchPublicationMetrics($this->account, ['v1' => MediaType::Video])['v1']->values;

        $this->assertSame(2000, $metrics['views'], 'Les vues temps réel de la Data API priment sur les vues différées d\'Analytics.');
        $this->assertSame(22, $metrics['shares']);
        $this->assertSame(18000, $metrics['watch_time_seconds']);
        $this->assertSame(41.5, $metrics['avg_view_percentage']);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'youtubeanalytics')
            && $request['dimensions'] === 'video' && $request['sort'] === '-views' && $request['filters'] === 'video==v1');
    }

    public function test_refused_analytics_keeps_data_api_metrics_and_warns(): void
    {
        Http::fake([
            'www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => [$this->video('v1', 'public', ['viewCount' => '10'])]]),
            'youtubeanalytics.googleapis.com/*' => Http::response(['error' => ['code' => 403, 'message' => 'Forbidden', 'errors' => [['reason' => 'forbidden']]]], 403),
        ]);

        $connector = new YouTubeConnector;
        $metrics = $connector->fetchPublicationMetrics($this->account, ['v1' => MediaType::Video]);

        $this->assertSame(10, $metrics['v1']->values['views']);
        $this->assertCount(1, $connector->warnings());
    }

    public function test_errors_are_translated_into_business_exceptions(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::sequence()
            ->push(['error' => ['code' => 401, 'message' => 'Invalid Credentials', 'errors' => [['reason' => 'authError']]]], 401)
            ->push(['error' => ['code' => 403, 'message' => 'Quota', 'errors' => [['reason' => 'quotaExceeded']]]], 403)]);

        try {
            (new YouTubeConnector)->fetchProfile($this->account);
            $this->fail('Jeton expiré attendu');
        } catch (TokenExpiredException) {
        }

        $this->expectException(QuotaExceededException::class);
        (new YouTubeConnector)->fetchProfile($this->account);
    }

    public function test_raw_payloads_are_stored_without_tokens(): void
    {
        $log = SyncLog::query()->create([
            'social_account_id' => $this->account->id, 'job_type' => SyncJobType::TokenRefresh,
            'trigger' => SyncTrigger::Manual, 'status' => SyncStatus::Running, 'started_at' => now(),
        ]);
        $this->account->update(['refresh_token' => 'secret-refresh']);
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['access_token' => 'very-secret', 'expires_in' => 3600])]);

        $connector = (new YouTubeConnector)->withLog($log);
        $connector->refreshToken($this->account);

        $payload = ApiRawPayload::query()->sole();
        $this->assertSame('[retiré]', $payload->payload['access_token']);
        $this->assertStringNotContainsString('very-secret', json_encode($payload->payload));
        $this->assertSame(1, $connector->apiCalls());
    }

    /**
     * @param  array<string, string>  $statistics
     * @return array<string, mixed>
     */
    private function video(string $id, string $privacy, array $statistics): array
    {
        return [
            'id' => $id,
            'snippet' => ['publishedAt' => '2026-11-30T18:00:00Z', 'title' => "Vidéo {$id}", 'thumbnails' => ['high' => ['url' => "https://i.ytimg.com/{$id}.jpg"]]],
            'contentDetails' => ['duration' => 'PT8M2S'],
            'statistics' => $statistics,
            'status' => ['privacyStatus' => $privacy],
        ];
    }
}
