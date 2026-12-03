<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CloudflareAudienceService
{
    public function breakdown(string $period = '24h'): array
    {
        if (! in_array($period, ['24h', '7d', '30d'], true)) {
            return $this->unavailable();
        }

        $token = config('services.cloudflare_analytics.api_token');
        $account = config('services.cloudflare_analytics.account_id');
        $site = config('services.cloudflare_analytics.site_tag');

        if (! is_string($token) || $token === '' ||
            ! is_string($account) || ! preg_match('/^[a-f0-9]{32}$/i', $account) ||
            ! is_string($site) || ! preg_match('/^[a-f0-9]{32}$/i', $site)) {
            return $this->unavailable();
        }

        $key = 'wasman:analytics:audience:v1:'.$period;
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $end = now('UTC');
        $start = match ($period) {
            '7d' => $end->copy()->startOfDay()->subDays(6),
            '30d' => $end->copy()->startOfDay()->subDays(29),
            default => $end->copy()->subDay(),
        };

        // Fixed allowlist: never accept arbitrary GraphQL fields from a request.
        $dimensions = [
            'countries' => 'countryName',
            'devices' => 'deviceType',
            'browsers' => 'userAgentBrowser',
            'systems' => 'userAgentOS',
            'pages' => 'requestPath',
            'referrers' => 'refererHost',
        ];
        $from = $start->format('Y-m-d\TH:i:s\Z');
        $to = $end->format('Y-m-d\TH:i:s\Z');
        $parts = [];
        foreach ($dimensions as $alias => $dimension) {
            $parts[] = sprintf(
                '%s: rumPageloadEventsAdaptiveGroups(limit: 10, orderBy: [count_DESC], filter: {datetime_geq: "%s", datetime_leq: "%s", siteTag: "%s"}) { count sum { visits } dimensions { %s } }',
                $alias, $from, $to, $site, $dimension
            );
        }
        $query = 'query { viewer { accounts(filter: {accountTag: "'.$account.'"}) { '
            .implode("\n", $parts).' } } }';

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(12)
                ->post(config('services.cloudflare_analytics.endpoint'), [
                    'query' => $query,
                ]);

            $payload = $response->json();
            if ($response->failed() || ! is_array($payload) ||
                ! empty($payload['errors'])) {
                Log::warning('Cloudflare audience insights query unavailable.', [
                    'http_status' => $response->status(),
                ]);
                return $this->unavailable();
            }
            $accountData = data_get($payload, 'data.viewer.accounts.0');
            if (! is_array($accountData)) {
                return $this->unavailable();
            }
            $result = ['available' => true, 'period' => $period, 'groups' => []];
            foreach ($dimensions as $alias => $dimension) {
                $rows = $accountData[$alias] ?? null;
                if (! is_array($rows)) {
                    return $this->unavailable();
                }
                $result['groups'][$alias] = [];
                foreach ($rows as $row) {
                    $label = data_get($row, 'dimensions.'.$dimension);
                    if (! is_string($label) || trim($label) === '') {
                        $label = $alias === 'referrers' ? 'Direct / Unknown' : 'Unknown';
                    }
                    $result['groups'][$alias][] = [
                        'label' => \Illuminate\Support\Str::limit($label, 120, ''),
                        'page_views' => (int) ($row['count'] ?? 0),
                        'visits' => (int) data_get($row, 'sum.visits', 0),
                    ];
                }
            }
            $result['updated_at'] = $end->toIso8601String();
            Cache::put($key, $result, now()->addMinutes(5));
            return $result;
        } catch (Throwable $e) {
            Log::warning('Cloudflare audience insights request failed.', [
                'type' => get_class($e),
            ]);
            return $this->unavailable();
        }
    }

    private function unavailable(): array
    {
        return ['available' => false, 'groups' => []];
    }
}
