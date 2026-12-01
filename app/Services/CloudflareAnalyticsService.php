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

    public function trends(int $days = 7): array
    {
        // Only support approved reporting periods.
        if (! in_array($days, [7, 30], true)) {
            return $this->unavailable();
        }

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
            return $this->unavailable();
        }

        $cacheKey = "wasman:analytics:trends:{$days}d";

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $end = now('UTC');

        // Include today and the preceding days.
        $start = $end->copy()
            ->startOfDay()
            ->subDays($days - 1);

        $query = sprintf(
            <<<'GRAPHQL'
query {
  viewer {
    accounts(filter: {accountTag: "%s"}) {
      daily: rumPageloadEventsAdaptiveGroups(
        limit: 35
        orderBy: [date_ASC]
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
        dimensions {
          date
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
                Log::warning('Cloudflare traffic trends HTTP error.', [
                    'status' => $response->status(),
                ]);

                return $this->unavailable();
            }

            $payload = $response->json();

            if (
                ! is_array($payload) ||
                ! empty($payload['errors'])
            ) {
                Log::warning('Cloudflare trends GraphQL error.');

                return $this->unavailable();
            }

            $accounts = data_get(
                $payload,
                'data.viewer.accounts'
            );

            if (! is_array($accounts) ||
                count($accounts) === 0) {
                return $this->unavailable();
            }

            $rows = data_get($accounts, '0.daily');

            if (! is_array($rows)) {
                return $this->unavailable();
            }

            $grouped = [];

            foreach ($rows as $row) {
                $date = data_get($row, 'dimensions.date');

                if (! is_string($date)) {
                    continue;
                }

                $grouped[$date] = [
                    'visits' => (int) data_get(
                        $row, 'sum.visits', 0
                    ),
                    'page_views' => (int) data_get(
                        $row, 'count', 0
                    ),
                ];
            }

            $series = [];

            for ($i = 0; $i < $days; $i++) {
                $date = $start->copy()
                    ->addDays($i)
                    ->format('Y-m-d');

                $series[] = [
                    'date' => $date,
                    'visits' => $grouped[$date]['visits'] ?? 0,
                    'page_views' =>
                        $grouped[$date]['page_views'] ?? 0,
                ];
            }

            $result = [
                'available' => true,
                'period_days' => $days,
                'series' => $series,
                'total_visits' => array_sum(
                    array_column($series, 'visits')
                ),
                'total_page_views' => array_sum(
                    array_column($series, 'page_views')
                ),
                'updated_at' => $end->toIso8601String(),
            ];

            Cache::put(
                $cacheKey,
                $result,
                now()->addMinutes(5)
            );

            return $result;

        } catch (Throwable $exception) {
            Log::warning('Cloudflare trends unavailable.', [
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
