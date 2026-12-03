@extends('layouts.admin')
@section('title', 'Manage Knowledge Bites')
@section('content')
<div style="max-width:1180px;margin:24px auto;padding:0 16px;font-family:Manrope,Arial,sans-serif;color:#103746;">
<style>
.kb-panel{background:#fff;border:1px solid #dcebed;border-radius:16px;padding:24px;margin-bottom:22px}
.kb-input{display:block;width:100%;padding:11px;border:1px solid #b8ccd2;border-radius:8px;margin-top:6px}
.kb-btn{cursor:pointer;border:0;border-radius:9px;padding:10px 16px;background:#087f9c;color:white;font-weight:700}
.kb-btn-danger{background:#ac3444}.kb-btn-alt{background:#183948}.kb-flex{display:flex;gap:16px;flex-wrap:wrap;align-items:end}.kb-flex>*{flex:1;min-width:190px}
.kb-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px}
.kb-tag{border:1px solid #d3e2e5;padding:12px;border-radius:10px;background:#f7fbfc}
.kb-note{font-size:13px;color:#607a83}.kb-item{border-top:1px solid #e3edf0;padding:15px 0}
</style>
<div class="kb-panel" style="background:linear-gradient(120deg,#052f43,#087f9c);color:white">
<h1 style="margin:0 0 8px;font-size:30px;color:white">Knowledge Bites Management</h1>
<p style="margin:0">Create categories, upload PDFs and covers, edit documents, control publication, and feature important resources at the top.</p>
<a href="{{ url('/knowledge_bite') }}" style="color:#a5fff0" target="_blank" rel="noopener">View public Knowledge Bites page</a>
</div>
@if(session('success'))<div class="kb-panel" role="status" style="background:#e4f9e9">{{session('success')}}</div>@endif
@if($errors->any())<div class="kb-panel" role="alert" style="background:#fff1ef"><strong>Correct these details:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="kb-panel"><h2>Manage Categories</h2>
<p class="kb-note">The original five categories are preserved. Categories with documents cannot be deleted until their documents are moved or deleted.</p>
<form method="POST" action="{{ route('admin.knowledge-bite-categories.store') }}" class="kb-flex" style="margin-bottom:16px">@csrf
<label>New category name<input class="kb-input" name="name" required maxlength="100" placeholder="e.g. Marine Pollution"></label>
<button class="kb-btn" type="submit" style="flex:0 0 auto">Create Category</button></form>
<div class="kb-grid">@foreach($categories as $category)
<div class="kb-tag"><strong>{{ $category->name }}</strong><div class="kb-note">{{ $bites->getCollection()->where('category',$category->name)->count() }} on this page</div>
<form method="POST" action="{{ route('admin.knowledge-bite-categories.update', $category) }}" style="margin-top:10px">@csrf @method('PATCH')
<input class="kb-input" name="name" value="{{ $category->name }}" required maxlength="100" aria-label="Rename category {{ $category->name }}">
<button class="kb-btn kb-btn-alt" style="margin-top:8px" type="submit">Rename</button></form>
<form method="POST" action="{{ route('admin.knowledge-bite-categories.destroy', $category) }}" onsubmit="return confirm('Delete this empty category?')" style="margin-top:8px">@csrf @method('DELETE')<button class="kb-btn kb-btn-danger" type="submit">Delete empty category</button></form>
</div>@endforeach</div></section>
<section class="kb-panel"><h2>Upload Knowledge Bite</h2>
<form method="POST" action="{{route('admin.knowledge-bites.store')}}" enctype="multipart/form-data" style="display:grid;gap:15px;max-width:850px">@csrf
<label>Document title *<input class="kb-input" name="title" required maxlength="255" value="{{old('title')}}"></label>
<label>Choose category *<select class="kb-input" name="category" required><option value="">Select a category</option>@foreach($categories as $category)<option value="{{ $category->name }}" @selected(old('category')===$category->name)>{{ $category->name }}</option>@endforeach</select></label>
<label>Description *<textarea class="kb-input" name="description" required maxlength="4000" rows="4">{{old('description')}}</textarea></label>
<label>PDF * (up to 20 MB)<input class="kb-input" type="file" name="pdf" accept=".pdf,application/pdf" required></label>
<label>Cover image * (JPG, PNG or WebP, up to 5 MB)<input class="kb-input" type="file" name="cover" accept="image/jpeg,image/png,image/webp" required></label>
<label><input type="checkbox" name="publish" value="1" @checked(old('publish'))> Publish immediately</label>
<button class="kb-btn" type="submit" style="justify-self:start">Save Knowledge Bite</button></form></section>
<section class="kb-panel"><h2>Uploaded Documents</h2>
@forelse($bites as $bite)
<div class="kb-item"><h3 style="margin:0">{{ $bite->title }}</h3><p class="kb-note">{{ $bite->category ?: 'Uncategorised' }} · {{ $bite->is_published ? 'Published' : 'Draft' }} @if($bite->is_featured) · ⭐ Featured @endif · {{ $bite->created_at->format('j M Y') }}</p>
<details><summary style="cursor:pointer;font-weight:700">Edit document and category</summary>
<form method="POST" action="{{ route('admin.knowledge-bites.update',$bite) }}" enctype="multipart/form-data" style="display:grid;gap:10px;margin:12px 0;max-width:800px">@csrf @method('PATCH')
<label>Title<input class="kb-input" name="title" value="{{ $bite->title }}" required></label>
<label>Category<select class="kb-input" name="category" required>@foreach($categories as $cat)<option value="{{ $cat->name }}" @selected($bite->category===$cat->name)>{{ $cat->name }}</option>@endforeach</select></label>
<label>Description<textarea class="kb-input" name="description" rows="3" required>{{ $bite->description }}</textarea></label>
<label>Replace PDF (optional)<input class="kb-input" type="file" name="pdf" accept=".pdf,application/pdf"></label>
<label>Replace cover (optional)<input class="kb-input" type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
<button type="submit" class="kb-btn" style="justify-self:start">Save Changes</button></form></details>
<form method="POST" action="{{route('admin.knowledge-bites.status',$bite)}}" style="display:inline-block;margin:8px 8px 0 0">@csrf @method('PATCH')<input type="hidden" name="publish" value="{{ $bite->is_published ? '0' : '1' }}"><button class="kb-btn kb-btn-alt" type="submit">{{ $bite->is_published ? 'Unpublish' : 'Publish' }}</button></form>
<form method="POST" action="{{ route('admin.knowledge-bites.featured', $bite) }}" style="display:inline-block;margin:8px 8px 0 0">@csrf @method('PATCH')
<input type="hidden" name="featured" value="{{ $bite->is_featured ? '0' : '1' }}">
<button class="kb-btn" type="submit" @disabled(! $bite->is_featured && ! $bite->is_published)>{{ $bite->is_featured ? 'Remove from Featured' : '⭐ Feature at Top' }}</button>
</form>
<form method="POST" action="{{route('admin.knowledge-bites.destroy',$bite)}}" style="display:inline-block" onsubmit="return confirm('Permanently delete this document, PDF and cover?')">@csrf @method('DELETE')<button class="kb-btn kb-btn-danger" type="submit">Delete</button></form>
</div>
@empty<p>No uploaded documents yet. Your existing hard-coded Knowledge Bites remain available on the public website.</p>@endforelse
{{ $bites->links() }}</section>
</div>
@endsection
