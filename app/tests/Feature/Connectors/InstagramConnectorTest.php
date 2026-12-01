<?php

namespace Tests\Feature\Connectors;

use App\Enums\MediaType;
use App\Enums\PlatformSlug;
use App\Models\SocialAccount;
use App\Services\Social\Connectors\InstagramConnector;
use App\Services\Social\Exceptions\TokenExpiredException;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstagramConnectorTest extends TestCase
{
    use RefreshDatabase;

    private SocialAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.instagram.client_id' => 'ig-app', 'services.instagram.client_secret' => 'ig-secret']);
        $this->seed(SocialPlatformSeeder::class);
        $this->account = SocialAccount::factory()->forPlatform(PlatformSlug::Instagram)->create([
            'external_id' => '1789',
            'access_token' => 'ig-long',
            'token_expires_at' => now()->addDays(50),
        ]);
        Http::preventStrayRequests();
    }

    public function test_code_is_exchanged_for_a_long_lived_token(): void
    {
        Http::fake([
            'api.instagram.com/oauth/access_token' => Http::response(['data' => [[
                'access_token' => 'short', 'user_id' => 1789, 'permissions' => 'instagram_business_basic,instagram_business_manage_insights',
            ]]]),
            'graph.instagram.com/access_token*' => Http::response(['access_token' => 'long', 'token_type' => 'bearer', 'expires_in' => 5183944]),
        ]);

        $tokens = (new InstagramConnector)->exchangeCode('abc123#_', 'https://example.test/retour');

        $this->assertSame('long', $tokens->accessToken);
        $this->assertSame('1789', $tokens->externalUserId);
        $this->assertSame(['instagram_business_basic', 'instagram_business_manage_insights'], $tokens->scopes);
        $this->assertTrue($tokens->expiresAt->isAfter(now()->addDays(59)));
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.instagram.com/oauth/access_token' && $request['code'] === 'abc123');
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'grant_type=ig_exchange_token'));
    }

    public function test_long_lived_token_is_refreshed_only_in_its_last_week(): void
    {
        $connector = new InstagramConnector;

        $this->assertFalse($connector->tokenNeedsRefresh($this->account));

        $this->account->token_expires_at = now()->addDays(5);
        $this->assertTrue($connector->tokenNeedsRefresh($this->account));
    }

    public function test_media_list_follows_paging_and_maps_types(): void
    {
        Http::fake(['graph.instagram.com/v27.0/1789/media*' => Http::sequence()
            ->push(['data' => [
                ['id' => '11', 'media_type' => 'VIDEO', 'permalink' => 'https://www.instagram.com/reel/a/', 'timestamp' => '2026-11-30T18:00:00+0000', 'like_count' => 80, 'comments_count' => 4],
            ], 'paging' => ['next' => 'https://graph.instagram.com/v27.0/1789/media?after=xyz']])
            ->push(['data' => [
                ['id' => '12', 'media_type' => 'CAROUSEL_ALBUM', 'timestamp' => '2026-11-20T08:00:00+0000'],
            ]])]);

        $publications = (new InstagramConnector)->fetchPublications($this->account);

        $this->assertSame([MediaType::Reel, MediaType::Carousel], array_map(fn ($publication) => $publication->mediaType, $publications));
        $this->assertSame(80, $publications[0]->metrics->values['likes']);
        $this->assertNull($publications[0]->metrics->values['views']);
        Http::assertSentCount(2);
    }

    public function test_reel_insights_convert_milliseconds_and_skip_refused_media(): void
    {
        Http::fake([
            'graph.instagram.com/v27.0/11/insights*' => Http::response(['data' => [
                ['name' => 'views', 'period' => 'lifetime', 'values' => [['value' => 5400]]],
                ['name' => 'reach', 'period' => 'lifetime', 'values' => [['value' => 4100]]],
                ['name' => 'saved', 'period' => 'lifetime', 'values' => [['value' => 33]]],
                ['name' => 'ig_reels_avg_watch_time', 'period' => 'lifetime', 'values' => [['value' => 7350]]],
            ]]),
            'graph.instagram.com/v27.0/12/insights*' => Http::response(['error' => ['message' => '(#10) Not enough viewers', 'type' => 'OAuthException', 'code' => 10]], 400),
        ]);

        $connector = new InstagramConnector;
        $metrics = $connector->fetchPublicationMetrics($this->account, ['11' => MediaType::Reel, '12' => MediaType::Image]);

        $this->assertSame(['11'], array_map('strval', array_keys($metrics)));
        $this->assertSame(5400, $metrics['11']->values['views']);
        $this->assertSame(33, $metrics['11']->values['saves']);
        $this->assertSame(7, $metrics['11']->values['avg_view_duration_seconds']);
        $this->assertNull($metrics['11']->values['shares']);
        $this->assertCount(1, $connector->warnings());
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/11/insights') && str_contains(urldecode($request->url()), 'ig_reels_avg_watch_time'));
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/12/insights') && ! str_contains($request->url(), 'ig_reels'));
    }

    public function test_invalid_token_error_code_190(): void
    {
        Http::fake(['graph.instagram.com/*' => Http::response(['error' => ['message' => 'Error validating access token', 'type' => 'OAuthException', 'code' => 190]], 400)]);

        $this->expectException(TokenExpiredException::class);
        (new InstagramConnector)->fetchProfile($this->account);
    }
}
