<?php

namespace Tests\Feature;

use App\Services\CloudflareAnalyticsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudflareAnalyticsServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Never use the production cache or credentials.
        config()->set('cache.default', 'array');

        config()->set('services.cloudflare_analytics', [
            'api_token' => 'fake-test-token',
            'account_id' => str_repeat('a', 32),
            'site_tag' => str_repeat('b', 32),
            'endpoint' => 'https://api.cloudflare.com/client/v4/graphql',
        ]);

        Cache::forget('wasman:analytics:summary:24h');
    }

    public function test_it_reads_visits_and_page_views(): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'data' => [
                    'viewer' => [
                        'accounts' => [
                            [
                                'totals' => [
                                    [
                                        'count' => 12,
                                        'sum' => ['visits' => 1],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = app(CloudflareAnalyticsService::class)
            ->summary();

        $this->assertTrue($result['available']);
        $this->assertSame(1, $result['visits']);
        $this->assertSame(12, $result['page_views']);

        Http::assertSent(function ($request) {
            $query = $request['query'] ?? '';

            return $request->url() ===
                    'https://api.cloudflare.com/client/v4/graphql'
                && $request->hasHeader(
                    'Authorization',
                    'Bearer fake-test-token'
                )
                && str_contains(
                    $query,
                    str_repeat('a', 32)
                )
                && str_contains(
                    $query,
                    str_repeat('b', 32)
                );
        });
    }

    public function test_it_handles_cloudflare_errors(): void
    {
        Http::fake([
            'api.cloudflare.com/*' =>
                Http::response([
                    'errors' => [
                        ['message' => 'Temporary API error'],
                    ],
                ], 200),
        ]);

        $result = app(CloudflareAnalyticsService::class)
            ->summary();

        $this->assertFalse($result['available']);
    }

    public function test_it_caches_successful_statistics(): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'data' => [
                    'viewer' => [
                        'accounts' => [
                            [
                                'totals' => [
                                    [
                                        'count' => 12,
                                        'sum' => ['visits' => 1],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(CloudflareAnalyticsService::class);

        $first = $service->summary();
        $second = $service->summary();

        $this->assertSame($first, $second);
        Http::assertSentCount(1);
    }

    public function test_missing_credentials_prevent_api_requests(): void
    {
        config()->set(
            'services.cloudflare_analytics.api_token',
            null
        );

        Http::fake();

        $result = app(CloudflareAnalyticsService::class)
            ->summary();

        $this->assertFalse($result['available']);
        Http::assertNothingSent();
    }


    public function test_seven_day_traffic_trends(): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'data' => [
                    'viewer' => [
                        'accounts' => [
                            [
                                'daily' => [
                                    [
                                        'count' => 12,
                                        'sum' => ['visits' => 3],
                                        'dimensions' => [
                                            'date' => now('UTC')
                                                ->toDateString(),
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = app(CloudflareAnalyticsService::class)
            ->trends(7);

        $this->assertTrue($result['available']);
        $this->assertSame(7, $result['period_days']);
        $this->assertCount(7, $result['series']);

        $this->assertSame(3, $result['total_visits']);
        $this->assertSame(12, $result['total_page_views']);

        $this->assertSame(
            now('UTC')->toDateString(),
            $result['series'][6]['date']
        );

        Http::assertSent(function ($request) {
            $query = $request['query'] ?? '';

            return str_contains(
                $query,
                'rumPageloadEventsAdaptiveGroups'
            ) && str_contains(
                $query,
                'date_ASC'
            );
        });
    }

    public function test_thirty_day_traffic_trends(): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'data' => [
                    'viewer' => [
                        'accounts' => [
                            ['daily' => []],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = app(CloudflareAnalyticsService::class)
            ->trends(30);

        $this->assertTrue($result['available']);
        $this->assertSame(30, $result['period_days']);
        $this->assertCount(30, $result['series']);

        $this->assertSame(0, $result['total_visits']);
        $this->assertSame(0, $result['total_page_views']);
    }

    public function test_invalid_reporting_period_is_rejected(): void
    {
        Http::fake();

        $result = app(CloudflareAnalyticsService::class)
            ->trends(365);

        $this->assertFalse($result['available']);

        Http::assertNothingSent();
    }

    public function test_trends_are_cached(): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'data' => [
                    'viewer' => [
                        'accounts' => [
                            ['daily' => []],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(CloudflareAnalyticsService::class);

        $first = $service->trends(7);
        $second = $service->trends(7);

        $this->assertSame($first, $second);

        Http::assertSentCount(1);
    }

    public function test_trends_handle_graphql_errors(): void
    {
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'errors' => [
                    ['message' => 'Invalid GraphQL query'],
                ],
            ], 200),
        ]);

        $result = app(CloudflareAnalyticsService::class)
            ->trends(7);

        $this->assertFalse($result['available']);
    }

}
