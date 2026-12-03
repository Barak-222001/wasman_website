{{-- Featured webinar flyer shares the existing homepage research spotlight visual style. --}}
@if($wasmanFeaturedWebinar && $wasmanFeaturedWebinar->flyer_path)
    @php($wasmanWebinarTarget = $wasmanFeaturedWebinar->video_path
        ? route('webinars.recording', $wasmanFeaturedWebinar->slug)
        : ($wasmanFeaturedWebinar->video_url ?: ($wasmanFeaturedWebinar->join_url ?: route('webinars.show', $wasmanFeaturedWebinar->slug))))
    <section class="home-spotlight-ad home-featured-webinar" aria-labelledby="home-webinar-title">
        <div class="section-container">
            <div class="spotlight-ad-heading">
                <span class="spotlight-ad-eyebrow">WASMaN WEBINAR</span>
                <h2 id="home-webinar-title">{{ $wasmanFeaturedWebinar->title }}</h2>
                <p>{{ $wasmanFeaturedWebinar->starts_at?->format('d F Y, g:i A') ?? 'Date to be announced' }}</p>
            </div>
            <div class="spotlight-ad-layout">
                <a class="spotlight-ad-flyer" href="{{ $wasmanWebinarTarget }}" @if($wasmanFeaturedWebinar->video_url || $wasmanFeaturedWebinar->join_url) target="_blank" rel="noopener noreferrer" @endif aria-label="Open webinar: {{ $wasmanFeaturedWebinar->title }}">
                    <img src="{{ route('webinars.flyer', $wasmanFeaturedWebinar->slug) }}" alt="Flyer: {{ $wasmanFeaturedWebinar->title }}" loading="lazy">
                    <span class="home-flyer-caption">{{ $wasmanFeaturedWebinar->hasRecording() ? 'Watch the webinar' : ($wasmanFeaturedWebinar->join_url ? 'Join or register' : 'View webinar details') }}</span>
                </a>
                <div class="spotlight-ad-details home-featured-research-details">
                    <span class="home-featured-label"><i class="fa-solid fa-video"></i> FEATURED WEBINAR</span>
                    <h3>{{ $wasmanFeaturedWebinar->title }}</h3>
                    @if($wasmanFeaturedWebinar->speaker)<p><strong>Presenter:</strong> {{ $wasmanFeaturedWebinar->speaker }}</p>@endif
                    @if($wasmanFeaturedWebinar->summary)<p>{{ $wasmanFeaturedWebinar->summary }}</p>@endif
                    <div class="home-featured-actions">
                        <a href="{{ $wasmanWebinarTarget }}" class="spotlight-ad-register" @if($wasmanFeaturedWebinar->video_url || $wasmanFeaturedWebinar->join_url) target="_blank" rel="noopener noreferrer" @endif>
                            {{ $wasmanFeaturedWebinar->hasRecording() ? 'Watch Webinar Video' : ($wasmanFeaturedWebinar->join_url ? 'Join / Register' : 'Webinar Details') }}
                        </a>
                        <a href="{{ route('webinars.show', $wasmanFeaturedWebinar->slug) }}" class="spotlight-ad-page-link">Webinar information</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
