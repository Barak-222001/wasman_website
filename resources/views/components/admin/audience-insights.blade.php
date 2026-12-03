    {{-- AUDIENCE INSIGHTS: aggregated, anonymous Cloudflare dimensions --}}
    <div class="analytics-panel">
        <h2><i class="fa-solid fa-users-viewfinder"></i> Audience &amp; Content Insights</h2>
        <p class="analytics-note">Aggregated page views by country, device, browser, operating system, page and referral source. These are not individual visitor profiles.</p>

        @if($audience['available'] ?? false)
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:18px;margin-top:20px;">
                @foreach([
                    'countries' => 'Visitor Countries',
                    'devices' => 'Device Types',
                    'browsers' => 'Web Browsers',
                    'systems' => 'Operating Systems',
                    'pages' => 'Most Viewed Pages',
                    'referrers' => 'Referral Sources',
                ] as $key => $heading)
                    <section style="border:1px solid #e2e8f0;border-radius:12px;padding:16px;min-width:0;">
                        <h3 style="font-size:17px;color:#203B4B;margin-bottom:12px;">{{ $heading }}</h3>
                        <div style="overflow-x:auto;">
                            <table style="width:100%;border-collapse:collapse;">
                                <thead><tr>
                                    <th scope="col" style="text-align:left;padding:8px;border-bottom:1px solid #e2e8f0;">Category</th>
                                    <th scope="col" style="text-align:right;padding:8px;border-bottom:1px solid #e2e8f0;">Views</th>
                                </tr></thead>
                                <tbody>
                                @forelse($audience['groups'][$key] ?? [] as $item)
                                    <tr>
                                        <td style="padding:9px 8px;border-bottom:1px solid #f1f5f9;overflow-wrap:anywhere;">{{ $item['label'] }}</td>
                                        <td style="padding:9px 8px;border-bottom:1px solid #f1f5f9;text-align:right;">{{ number_format($item['page_views']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" style="padding:12px 8px;color:#64748b;">No data in this period</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        @else
            <p class="analytics-note">Audience breakdowns are unavailable from Cloudflare. The existing visits and page-view reports remain accessible above.</p>
        @endif
    </div>
