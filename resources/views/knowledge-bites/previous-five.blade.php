{{-- Maximum five earlier publications. The newest published upload is already in the Latest section. --}}
@php
    $previousManagedBites = $publishedBites->slice(1, 5);
    // Keep the original Fisheries cards as fallback until new uploads fill the five slots.
    // These PDFs are also available in the existing category library.
    $legacyPreviousBites = collect([
        [
            'title' => 'The Fisheries Sector: From Catch to Consumer — Part 5',
            'part' => 'Part 5 of 5', 'date' => '21 September 2026',
            'slug' => 'cat-fisheries-value-chain-5',
            'image' => 'pics_vids/knowledge-bites/fisheries/part-5.webp',
            'summary' => 'The final part explores responsible fish consumption, the recovery of fish by-products and opportunities in a circular fisheries value chain.',
        ],
        [
            'title' => 'The Fisheries Sector: From Catch to Consumer — Part 4',
            'part' => 'Part 4 of 5', 'date' => '14 September 2026',
            'slug' => 'cat-fisheries-value-chain-4',
            'image' => 'pics_vids/knowledge-bites/fisheries/part-4.webp',
            'summary' => 'Part 4 examines fish transport, distribution, cold-chain services, wholesale, retail and marketing.',
        ],
        [
            'title' => 'The Fisheries Sector: From Catch to Consumer — Part 3',
            'part' => 'Part 3 of 5', 'date' => '7 September 2026',
            'slug' => 'cat-fisheries-value-chain-3',
            'image' => 'pics_vids/knowledge-bites/fisheries/part-3.webp',
            'summary' => 'Part 3 covers post-harvest handling, processing and packaging to preserve quality, improve food safety and reduce losses.',
        ],
    ]);
    // Without admin uploads, Part 5 belongs in the separate Latest section.
    $legacyPreviousBites = $legacyPreviousBites
        ->skip($publishedBites->isEmpty() ? 1 : 0)
        ->take(max(0, 5 - $previousManagedBites->count()));
@endphp
<section class="previous-knowledge-bites" id="previous-bites">
    <div class="content-container">
        <div class="section-title previous-bites-heading">
            <span class="section-label">PREVIOUS KNOWLEDGE BITES</span>
            <h2>Explore Earlier Knowledge Bites</h2>
            <p>Up to five recent publications. Older Knowledge Bites are available in the Knowledge Bite Library by category.</p>
        </div>
        <div class="current-bites-grid">
            @foreach($previousManagedBites as $bite)
                <article class="current-bite-card">
                    <div class="current-bite-photo">
                        <img src="{{ route('knowledge-bites.published.cover', $bite) }}" alt="{{ $bite->title }}" loading="lazy">
                    </div>
                    <div class="current-bite-body">
                        <span class="current-bite-category">{{ $bite->category ?: 'WASMaN Knowledge Bite' }}</span>
                        <h3>{{ $bite->title }}</h3>
                        <div class="current-bite-date"><i class="fa-regular fa-calendar"></i> {{ optional($bite->published_at)->format('j F Y') ?: 'Published' }}</div>
                        <p>{{ $bite->description }}</p>
                        <div class="current-bite-actions">
                            <a class="bite-read-button" href="{{ route('knowledge-bites.published.read', $bite) }}" target="_blank" rel="noopener">Read Knowledge Bite</a>
                            <a class="bite-download-button" href="{{ route('knowledge-bites.published.download', $bite) }}">Download PDF</a>
                        </div>
                    </div>
                </article>
            @endforeach
            @foreach($legacyPreviousBites as $bite)
                <article class="current-bite-card">
                    <div class="current-bite-photo">
                        <img src="{{ asset($bite['image']) }}" alt="{{ $bite['title'] }}" loading="lazy">
                    </div>
                    <div class="current-bite-body">
                        <span class="current-bite-category">Fisheries &amp; Aquaculture · {{ $bite['part'] }}</span>
                        <h3>{{ $bite['title'] }}</h3>
                        <div class="current-bite-date"><i class="fa-regular fa-calendar"></i> {{ $bite['date'] }}</div>
                        <p>{{ $bite['summary'] }}</p>
                        <div class="current-bite-actions">
                            <a class="bite-read-button" href="{{ route('knowledge-bites.read', $bite['slug']) }}" target="_blank" rel="noopener">Read Knowledge Bite</a>
                            <a class="bite-download-button" href="{{ route('knowledge-bites.download', $bite['slug']) }}">Download PDF</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
