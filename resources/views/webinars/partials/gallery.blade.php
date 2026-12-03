{{-- Only webinars with a recording. No extra upload or duplicate records. --}}
@php($wasmanGalleryWebinars = \App\Models\Webinar::published()->where(fn($q)=>$q->whereNotNull('video_path')->orWhereNotNull('video_url'))->orderByDesc('starts_at')->limit(12)->get())
<section class="wm-integration"><h2>Webinar Recordings</h2><div class="wm-webinar-grid">
@forelse($wasmanGalleryWebinars as $webinar)
<article class="wm-webinar-card"><a href="{{ $webinar->video_path ? route('webinars.recording',$webinar->slug) : ($webinar->video_url ?: route('webinars.show',$webinar->slug)) }}" @if($webinar->video_url) target="_blank" rel="noopener noreferrer" @endif><img loading="lazy" src="{{ route('webinars.flyer',$webinar->slug) }}" alt="{{ $webinar->title }}"><div class="wm-webinar-content"><h3>{{ $webinar->title }}</h3><span>Watch webinar video</span></div></a></article>
@empty<p>Recorded webinars will appear here once published.</p>@endforelse</div></section>
