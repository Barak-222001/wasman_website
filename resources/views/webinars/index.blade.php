<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>WASMaN Webinars</title><link rel="stylesheet" href="{{ asset('css/webinars.css') }}"></head>
<body>
@include('components.heading')
<main class="wm-webinars"><h1>WASMaN Webinars</h1><p>Explore upcoming talks and recordings from our aquatic science community.</p>
<div class="wm-webinar-grid">
@forelse($webinars as $webinar)
<article class="wm-webinar-card"><a href="{{ route('webinars.show', $webinar->slug) }}"><img loading="lazy" src="{{ route('webinars.flyer',$webinar->slug) }}" alt="Flyer for {{ $webinar->title }}"></a>
<div class="wm-webinar-content"><small>{{ $webinar->starts_at?->format('d M Y, g:i A') ?? 'Date to be announced' }}</small><h2><a href="{{ route('webinars.show',$webinar->slug) }}">{{ $webinar->title }}</a></h2><p>{{ \Illuminate\Support\Str::limit($webinar->summary,125) }}</p>
<a href="{{ route('webinars.show',$webinar->slug) }}">{{ $webinar->hasRecording() ? 'Watch webinar' : 'Webinar details' }}</a></div></article>
@empty<p>No webinars have been published yet.</p>@endforelse
</div>{{ $webinars->links() }}</main></body></html>
