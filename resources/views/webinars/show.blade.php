<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $webinar->title }} | WASMaN</title><link rel="stylesheet" href="{{ asset('css/webinars.css') }}"></head><body>
@include('components.heading')
<main class="wm-webinars wm-webinar-detail"><p><a href="{{ route('webinars.index') }}">← All webinars</a></p>
<h1>{{ $webinar->title }}</h1><p>{{ $webinar->starts_at?->format('d M Y, g:i A') ?? 'Date to be announced' }}</p>
@if($webinar->speaker)<p><strong>Speaker:</strong> {{ $webinar->speaker }}</p>@endif
<img class="wm-webinar-poster" src="{{ route('webinars.flyer',$webinar->slug) }}" alt="{{ $webinar->title }} flyer">
<p class="wm-preline">{{ $webinar->summary }}</p>
@if($webinar->video_path)
<h2>Watch the webinar</h2><video controls preload="metadata" playsinline style="width:100%;max-width:840px"><source src="{{ route('webinars.recording',$webinar->slug) }}">Your browser does not support this video.</video>
@elseif($webinar->video_url)
<p><a href="{{ $webinar->video_url }}" target="_blank" rel="noopener noreferrer">Watch the webinar recording</a></p>
@elseif($webinar->join_url)
<p><a href="{{ $webinar->join_url }}" target="_blank" rel="noopener noreferrer">Join or register for the webinar</a></p>
@else<p>Recording or joining details will be published when available.</p>@endif
</main></body></html>
