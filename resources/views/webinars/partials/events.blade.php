{{-- Include in existing Events content; does not replace other events. --}}
@php($wasmanEventWebinars = \App\Models\Webinar::published()->orderByDesc('starts_at')->limit(6)->get())
<section class="wm-integration"><h2>WASMaN Webinars</h2>
<div class="wm-webinar-grid">@forelse($wasmanEventWebinars as $webinar)
<article class="wm-webinar-card"><a href="{{ route('webinars.show',$webinar->slug) }}"><img loading="lazy" src="{{ route('webinars.flyer',$webinar->slug) }}" alt="{{ $webinar->title }} webinar flyer"><div class="wm-webinar-content"><h3>{{ $webinar->title }}</h3><p>{{ $webinar->starts_at?->format('d M Y') ?? 'Coming soon' }}</p><span>{{ $webinar->hasRecording() ? 'Watch video' : 'View webinar' }}</span></div></a></article>
@empty<p>Webinars will be announced here.</p>@endforelse</div>
<p><a href="{{ route('webinars.index') }}">View all webinars</a></p></section>
