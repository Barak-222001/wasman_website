@extends('layouts.admin')

@section('title', 'Website Analytics')

@push('styles')
<style>
.analytics-page {
    padding: 28px;
}
.analytics-heading {
    margin-bottom: 28px;
}
.analytics-heading h1 {
    font-size: 28px;
    color: #203B4B;
    margin-bottom: 8px;
}
.analytics-heading p {
    color: #64748b;
}
.analytics-panel {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 24px;
    margin-bottom: 20px;
}
.analytics-panel h2 {
    font-size: 20px;
    margin-bottom: 12px;
}
.analytics-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 18px;
}
.analytics-button {
    display: inline-block;
    background: #203B4B;
    color: white;
    text-decoration: none;
    padding: 12px 18px;
    border-radius: 8px;
    font-weight: 600;
}
.analytics-button:hover {
    background: #162c38;
    color: white;
}
.analytics-note {
    color: #64748b;
    font-size: 14px;
    margin-top: 14px;
}
</style>
@endpush

@section('content')
<div class="analytics-page">


    {{-- ANALYTICS REPORTING PERIOD --}}
    <div class="analytics-panel">
        <h2>
            <i class="fa-solid fa-calendar-days"></i>
            Reporting Period
        </h2>

        <div class="analytics-actions">

            <a href="{{ route('admin.analytics', ['period' => '24h']) }}"
               class="analytics-button"
               style="{{ $period === '24h' ? 'background:#20C56B;color:#ffffff;' : '' }}">
                Last 24 Hours
            </a>

            <a href="{{ route('admin.analytics', ['period' => '7d']) }}"
               class="analytics-button"
               style="{{ $period === '7d' ? 'background:#20C56B;color:#ffffff;' : '' }}">
                Last 7 Days
            </a>

            <a href="{{ route('admin.analytics', ['period' => '30d']) }}"
               class="analytics-button"
               style="{{ $period === '30d' ? 'background:#20C56B;color:#ffffff;' : '' }}">
                Last 30 Days
            </a>

        </div>
    </div>


   Website Traffic —
{{ $period === '24h' ? 'Last 24 Hours' : ($period === '7d' ? 'Last 7 Days' : 'Last 30 Days') }}

        @if($analytics['available'] ?? false)

            <div style="
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 16px;
                margin-top: 20px;
            ">

                <div style="
                    padding: 24px;
                    border-radius: 12px;
                    background: #f0fdf4;
                    border: 1px solid #bbf7d0;
                ">
                    <p>Website Visits</p>
                    <h2 style="font-size: 36px; color: #166534;">
                        {{ number_format($analytics['visits']) }}
                    </h2>
                </div>

                <div style="
                    padding: 24px;
                    border-radius: 12px;
                    background: #eff6ff;
                    border: 1px solid #bfdbfe;
                ">
                    <p>Page Views</p>
                    <h2 style="font-size: 36px; color: #1d4ed8;">
                        {{ number_format($analytics['page_views']) }}
                    </h2>
                </div>

            </div>

            Reporting period:
{{ $period === '24h' ? 'rolling 24 hours' : ($period === '7d' ? '7 calendar days' : '30 calendar days') }}
(UTC).

        @else

            <p style="
                margin-top: 16px;
                padding: 16px;
                background: #f8fafc;
                border-radius: 8px;
                color: #475569;
            ">
                <i class="fa-solid fa-circle-info"></i>
                Live analytics statistics are currently unavailable.
                Please use the Cloudflare reporting link below.
            </p>

        @endif
    </div>


    {{-- DAILY TRAFFIC TREND --}}
    @if(
        $period !== '24h' &&
        is_array($trends ?? null) &&
        ($trends['available'] ?? false)
    )
        <div class="analytics-panel">
            <h2>
                <i class="fa-solid fa-chart-line"></i>
                Daily Website Traffic
            </h2>

            <p class="analytics-note">
                Daily visits and page views, UTC.
            </p>

            <div style="position:relative; height:350px;">
                <canvas id="wasmanTrafficChart"></canvas>
            </div>
        </div>

        @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const canvas = document.getElementById('wasmanTrafficChart');

                if (!canvas || typeof Chart === 'undefined') {
                    return;
                }

                const rows = @json($trends['series']);

                new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: rows.map(row => row.date),
                        datasets: [
                            {
                                label: 'Page Views',
                                data: rows.map(row => row.page_views),
                                borderColor: '#203B4B',
                                backgroundColor: 'rgba(32,59,75,0.12)',
                                borderWidth: 2,
                                tension: 0.25
                            },
                            {
                                label: 'Visits',
                                data: rows.map(row => row.visits),
                                borderColor: '#20C56B',
                                backgroundColor: 'rgba(32,197,107,0.12)',
                                borderWidth: 2,
                                tension: 0.25
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        }
                    }
                });
            });
        </script>
        @endpush
    @endif


<x-admin.audience-insights :period="$period" />
    <div class="analytics-heading">
        <h1>Website Analytics</h1>
        <p>
            Monitor WASMaN website traffic, audience reach,
            page views and performance.
        </p>
    </div>

    <div class="analytics-panel">
        <h2>Cloudflare Web Analytics</h2>

        <p>
            Website visitor tracking is active on WASMaN's
            public pages. View the latest traffic statistics,
            popular pages, visitor locations and performance
            reports using Cloudflare Web Analytics.
        </p>

        <div class="analytics-actions">
            <a
                href="https://dash.cloudflare.com/"
                target="_blank"
                rel="noopener noreferrer"
                class="analytics-button"
            >
                <i class="fa-solid fa-chart-line"></i>
                Open Live Analytics
            </a>
        </div>

        <p class="analytics-note">
            Cloudflare sign-in and appropriate account access
            are required to view reports.
        </p>
    </div>

    <div class="analytics-panel">
        <h2>Dashboard Integration</h2>

        <p>
            This administrator page is ready for direct
            integration with Cloudflare's analytics API.
            Once configured, verified visitor statistics
            can be displayed here without opening
            Cloudflare separately.
        </p>
    </div>

</div>
@endsection
