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

    {{-- LIVE WEBSITE TRAFFIC --}}
    <div class="analytics-panel">
        <h2>
            <i class="fa-solid fa-chart-column"></i>
            Website Traffic — Last 24 Hours
        </h2>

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

            <p class="analytics-note">
                Source: Cloudflare Web Analytics.
                Statistics are cached for five minutes.
                Reporting period: last 24 hours (UTC).
            </p>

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
