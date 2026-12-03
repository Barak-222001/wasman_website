@extends('layouts.admin')

@section('title', 'Webinar Publishing')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/webinars.css') }}">
<style>
    /* Keep the webinar publishing component inside the existing admin dashboard. */
    .admin-content .wm-webinars { max-width: 1100px; margin: 0 auto; padding: 0; }
    .admin-content .wm-webinars .wm-admin { max-width: 100%; }
    .admin-content .wm-webinars input,
    .admin-content .wm-webinars select,
    .admin-content .wm-webinars textarea { max-width: 100%; box-sizing: border-box; }
</style>
@endpush

@section('content')
<div class="wm-webinars">
<div class="wm-admin"><h1>Webinar publishing</h1>
<p>One webinar record powers Events, Photos & Videos, and the homepage flyer.</p>
<p>For large recordings, use the external video link rather than uploading the file. Videos must be smaller than both the 50 MB application limit and your server upload limit.</p>
@if(session('success'))<p role="status" class="wm-message">{{ session('success') }}</p>@endif
@if($errors->any())<div role="alert" class="wm-error"><strong>Please correct:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="wm-form"><h2>Add webinar</h2><form method="post" action="{{ route('admin.webinars.store') }}" enctype="multipart/form-data">
@csrf
<label>Title <input name="title" required maxlength="255" value="{{ old('title') }}"></label>
<label>Description <textarea name="summary" rows="4">{{ old('summary') }}</textarea></label>
<label>Speaker <input name="speaker" value="{{ old('speaker') }}"></label>
<label>Date and time (site timezone) <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}"></label>
<label>Flyer image (JPG/PNG/WebP, up to 8 MB) <input type="file" name="flyer" accept="image/jpeg,image/png,image/webp" required></label>
<label>Recording file (optional; MP4/WebM/MOV, maximum 50 MB; smaller than PHP server upload limit) <input type="file" name="video" accept=".mp4,.webm,.mov,video/mp4,video/webm,video/quicktime"></label>
<label>External recording link (optional; HTTPS) <input type="url" name="video_url" placeholder="https://www.youtube.com/watch?..." value="{{ old('video_url') }}"></label>
<label>Joining/registration link (optional; HTTPS) <input type="url" name="join_url" placeholder="https://..." value="{{ old('join_url') }}"></label>
<label>Status <select name="status"><option value="draft">Draft</option><option value="published">Published</option></select></label>
<label class="wm-check"><input type="checkbox" value="1" name="is_featured"> Feature flyer on homepage</label>
<button type="submit">Publish webinar</button></form></section>
<section><h2>Existing webinars</h2>
@forelse($webinars as $webinar)
<details class="wm-form"><summary>{{ $webinar->title }} — {{ $webinar->status }} {{ $webinar->is_featured ? '· Featured' : '' }}</summary>
@if($webinar->status === 'published')<p><a href="{{ route('webinars.show',$webinar->slug) }}" target="_blank" rel="noopener">View public page</a></p>@endif
<form method="post" action="{{ route('admin.webinars.update',$webinar) }}" enctype="multipart/form-data">
@csrf @method('PATCH')
<label>Title <input name="title" required value="{{ $webinar->title }}"></label>
<label>Description <textarea name="summary">{{ $webinar->summary }}</textarea></label>
<label>Speaker <input name="speaker" value="{{ $webinar->speaker }}"></label>
<label>Date and time <input type="datetime-local" name="starts_at" value="{{ $webinar->starts_at?->format('Y-m-d\\TH:i') }}"></label>
<label>Replace flyer <input type="file" name="flyer" accept="image/jpeg,image/png,image/webp"></label>
<label>Replace video (maximum 50 MB; smaller than PHP server upload limit) <input type="file" name="video" accept=".mp4,.webm,.mov,video/mp4,video/webm,video/quicktime"></label>
<label class="wm-check"><input type="checkbox" name="remove_video" value="1"> Remove uploaded video</label>
<label>External recording URL <input type="url" name="video_url" value="{{ $webinar->video_url }}"></label>
<label>Join URL <input type="url" name="join_url" value="{{ $webinar->join_url }}"></label>
<label>Status <select name="status"><option value="draft" @selected($webinar->status==='draft')>Draft</option><option value="published" @selected($webinar->status==='published')>Published</option></select></label>
<label class="wm-check"><input type="checkbox" name="is_featured" value="1" @checked($webinar->is_featured)> Feature on homepage</label>
<button type="submit">Save changes</button></form>
<form method="post" action="{{ route('admin.webinars.destroy',$webinar) }}" onsubmit="return confirm('Delete this webinar and its stored files?')">@csrf @method('DELETE')<button type="submit" class="wm-danger">Delete webinar</button></form>
</details>
@empty<p>No webinars yet.</p>@endforelse
{{ $webinars->links() }}</section></div>
</div>
@endsection
