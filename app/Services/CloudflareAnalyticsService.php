<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CloudflareAnalyticsService
{
    public function summary(): array
    {
        $token = config('services.cloudflare_analytics.api_token');
        $accountId = config('services.cloudflare_analytics.account_id');
        $siteTag = config('services.cloudflare_analytics.site_tag');

        if (
            ! is_string($token) || $token === '' ||
            ! is_string($accountId) ||
            ! preg_match('/^[a-f0-9]{32}$/i', $accountId) ||
            ! is_string($siteTag) ||
            ! preg_match('/^[a-f0-9]{32}$/i', $siteTag)
        ) {
            return [
                'available' => false,
                'message' => 'Cloudflare Analytics configuration is incomplete.',
            ];
        }

        $cached = Cache::get('wasman:analytics:summary:24h');

        if (is_array($cached)) {
            return $cached;
        }

        $end = now('UTC');
        $start = $end->copy()->subDay();

        $query = sprintf(
            <<<'GRAPHQL'
query {
  viewer {
    accounts(filter: {accountTag: "%s"}) {
      totals: rumPageloadEventsAdaptiveGroups(
        limit: 1
        filter: {
          datetime_geq: "%s"
          datetime_leq: "%s"
          siteTag: "%s"
        }
      ) {
        count
        sum {
          visits
        }
      }
    }
  }
}
GRAPHQL,
            $accountId,
            $start->format('Y-m-d\TH:i:s\Z'),
            $end->format('Y-m-d\TH:i:s\Z'),
            $siteTag
        );

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(10)
                ->post(
                    config('services.cloudflare_analytics.endpoint'),
                    ['query' => $query]
                );

            if ($response->failed()) {
                Log::warning('Cloudflare Analytics HTTP request failed.', [
                    'status' => $response->status(),
                ]);

                return $this->unavailable();
            }

            $payload = $response->json();

            if (
                ! is_array($payload) ||
                ! empty($payload['errors']) ||
                ! empty($payload['data']['errors'])
            ) {
                Log::warning('Cloudflare Analytics GraphQL query failed.');

                return $this->unavailable();
            }

            $accounts = data_get($payload, 'data.viewer.accounts');

            if (! is_array($accounts) || count($accounts) === 0) {
                return $this->unavailable();
            }

            $rows = data_get($accounts, '0.totals', []);

            if (! is_array($rows)) {
                return $this->unavailable();
            }

            $summary = [
                'available' => true,
                'visits' => (int) data_get($rows, '0.sum.visits', 0),
                'page_views' => (int) data_get($rows, '0.count', 0),
                'period' => 'Last 24 hours',
                'updated_at' => $end->toIso8601String(),
            ];

            Cache::put(
                'wasman:analytics:summary:24h',
                $summary,
                now()->addMinutes(5)
            );

            return $summary;

        } catch (Throwable $exception) {
            Log::warning('Cloudflare Analytics is unavailable.', [
                'exception_type' => get_class($exception),
            ]);

            return $this->unavailable();
        }
    }

    private function unavailable(): array
    {
        return [
            'available' => false,
            'message' => 'Analytics data is temporarily unavailable.',
        ];
    }
}
