<?php

namespace Tests\Feature\Connectors;

use App\Enums\MediaType;
use App\Enums\PlatformSlug;
use App\Models\SocialAccount;
use App\Services\Social\Connectors\TikTokConnector;
use App\Services\Social\Exceptions\PermissionMissingException;
use App\Services\Social\Exceptions\TokenExpiredException;
use Carbon\CarbonImmutable;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TikTokConnectorTest extends TestCase
{
    use RefreshDatabase;

    private SocialAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.tiktok.client_id' => 'client-key', 'services.tiktok.client_secret' => 'client-secret']);
        $this->seed(SocialPlatformSeeder::class);
        $this->account = SocialAccount::factory()->forPlatform(PlatformSlug::TikTok)->create([
            'access_token' => 'tt-access',
            'refresh_token' => 'tt-refresh',
            'granted_scopes' => ['user.info.basic', 'user.info.stats', 'video.list'],
        ]);
        Http::preventStrayRequests();
    }

    public function test_authorization_url_uses_comma_separated_read_only_scopes(): void
    {
        $url = (new TikTokConnector)->authorizationUrl('state-1', 'https://example.test/retour');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://www.tiktok.com/v2/auth/authorize/?', $url);
        $this->assertSame('client-key', $query['client_key']);
        $this->assertSame('user.info.basic,user.info.profile,user.info.stats,video.list', $query['scope']);
        $this->assertStringNotContainsString('video.upload', $url);
        $this->assertStringNotContainsString('video.publish', $url);
    }

    public function test_refresh_returns_the_rotated_refresh_token(): void
    {
        Http::fake(['open.tiktokapis.com/v2/oauth/token/' => Http::response([
            'access_token' => 'act.new', 'expires_in' => 7200, 'refresh_token' => 'rft.new',
            'refresh_expires_in' => 15552000, 'open_id' => 'open-1', 'scope' => 'user.info.basic,video.list', 'token_type' => 'Bearer',
        ])]);

        $tokens = (new TikTokConnector)->refreshToken($this->account);

        $this->assertSame('rft.new', $tokens->refreshToken);
        $this->assertSame(['user.info.basic', 'video.list'], $tokens->scopes);
        Http::assertSent(fn (Request $request): bool => $request->isForm()
            && $request['grant_type'] === 'refresh_token' && $request['refresh_token'] === 'tt-refresh' && $request['client_key'] === 'client-key');
    }

    public function test_profile_only_requests_fields_allowed_by_granted_scopes(): void
    {
        Http::fake(['open.tiktokapis.com/v2/user/info/*' => Http::response([
            'data' => ['user' => ['open_id' => 'open-1', 'display_name' => 'Moi', 'follower_count' => 15230, 'likes_count' => 99000, 'video_count' => 48]],
            'error' => ['code' => 'ok', 'message' => '', 'log_id' => 'x'],
        ])]);

        $profile = (new TikTokConnector)->fetchProfile($this->account);

        $this->assertSame(15230, $profile->followers);
        $this->assertNull($profile->username);
        Http::assertSent(fn (Request $request): bool => str_contains(urldecode($request->url()), 'fields=open_id,avatar_url,display_name,follower_count')
            && ! str_contains($request->url(), 'username'));
    }

    public function test_video_list_paginates_with_cursor_until_the_since_date(): void
    {
        Http::fake(['open.tiktokapis.com/v2/video/list/*' => Http::sequence()
            ->push(['data' => ['videos' => [$this->video('1', '2026-11-30 19:00'), $this->video('2', '2026-11-28 12:00')], 'cursor' => 1764300000000, 'has_more' => true], 'error' => ['code' => 'ok']])
            ->push(['data' => ['videos' => [$this->video('3', '2026-11-20 12:00'), $this->video('4', '2026-10-01 12:00')], 'cursor' => 1764000000000, 'has_more' => true], 'error' => ['code' => 'ok']])]);

        $publications = (new TikTokConnector)->fetchPublications($this->account, CarbonImmutable::parse('2026-11-01'));

        $this->assertSame(['1', '2', '3'], array_map(fn ($publication) => $publication->externalId, $publications));
        $this->assertSame(4200, $publications[0]->metrics->values['views']);
        $this->assertSame(31, $publications[0]->metrics->values['shares']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => ($request->data()['cursor'] ?? null) === 1764300000000 && $request['max_count'] === 20);
    }

    public function test_video_query_is_batched_by_twenty(): void
    {
        Http::fake(['open.tiktokapis.com/v2/video/query/*' => Http::response(['data' => ['videos' => []], 'error' => ['code' => 'ok']])]);

        $ids = array_fill_keys(array_map('strval', range(1, 25)), MediaType::Video);
        (new TikTokConnector)->fetchPublicationMetrics($this->account, $ids);

        Http::assertSentCount(2);
    }

    public function test_api_errors_map_to_account_states(): void
    {
        Http::fake(['open.tiktokapis.com/*' => Http::sequence()
            ->push(['data' => [], 'error' => ['code' => 'access_token_invalid', 'message' => 'The access token is invalid']], 401)
            ->push(['data' => [], 'error' => ['code' => 'scope_not_authorized', 'message' => 'Scope missing']], 401)]);

        try {
            (new TikTokConnector)->fetchProfile($this->account);
            $this->fail('Jeton invalide attendu');
        } catch (TokenExpiredException $exception) {
            $this->assertSame('access_token_invalid', $exception->errorCode);
        }

        $this->expectException(PermissionMissingException::class);
        (new TikTokConnector)->fetchProfile($this->account);
    }

    /**
     * @return array<string, mixed>
     */
    private function video(string $id, string $createdAt): array
    {
        return [
            'id' => $id, 'create_time' => CarbonImmutable::parse($createdAt, 'UTC')->getTimestamp(), 'title' => "Vidéo {$id}",
            'duration' => 34, 'share_url' => "https://www.tiktok.com/@moi/video/{$id}",
            'view_count' => 4200, 'like_count' => 310, 'comment_count' => 12, 'share_count' => 31,
        ];
    }
}
