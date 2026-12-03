<?php

namespace Tests\Feature;

use App\Services\CloudflareAudienceService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudflareAudienceServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('cache.default', 'array');
        config()->set('services.cloudflare_analytics', [
            'api_token' => 'fake-test-token',
            'account_id' => str_repeat('a', 32),
            'site_tag' => str_repeat('b', 32),
            'endpoint' => 'https://api.cloudflare.com/client/v4/graphql',
        ]);
        foreach (['24h', '7d', '30d'] as $period) {
            Cache::forget('wasman:analytics:audience:v1:'.$period);
        }
    }

    public function test_audience_insights_are_parsed_and_cached(): void
    {
        $payload = ['data' => ['viewer' => ['accounts' => [[
            'countries' => [['count' => 8, 'sum' => ['visits' => 3], 'dimensions' => ['countryName' => 'Ghana']]],
            'devices' => [['count' => 8, 'sum' => ['visits' => 3], 'dimensions' => ['deviceType' => 'desktop']]],
            'browsers' => [],
            'systems' => [],
            'pages' => [['count' => 5, 'sum' => ['visits' => 2], 'dimensions' => ['requestPath' => '/']]],
            'referrers' => [],
        ]]]]];
        Http::fake(['api.cloudflare.com/*' => Http::response($payload, 200)]);
        $service = app(CloudflareAudienceService::class);
        $first = $service->breakdown('7d');
        $second = $service->breakdown('7d');
        $this->assertTrue($first['available']);
        $this->assertSame('Ghana', $first['groups']['countries'][0]['label']);
        $this->assertSame(8, $first['groups']['countries'][0]['page_views']);
        $this->assertSame($first, $second);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) =>
            str_contains($request['query'] ?? '', 'userAgentOS') &&
            str_contains($request['query'] ?? '', 'siteTag') &&
            $request->hasHeader('Authorization', 'Bearer fake-test-token')
        );
    }

    public function test_invalid_period_makes_no_http_request(): void
    {
        Http::fake();
        $this->assertFalse(app(CloudflareAudienceService::class)->breakdown('365d')['available']);
        Http::assertNothingSent();
    }

    public function test_graphql_errors_show_unavailable_not_fake_data(): void
    {
        Http::fake(['api.cloudflare.com/*' => Http::response(['errors' => [['message' => 'error']]], 200)]);
        $this->assertFalse(app(CloudflareAudienceService::class)->breakdown('24h')['available']);
    }
}
