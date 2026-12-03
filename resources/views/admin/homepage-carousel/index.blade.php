@extends('layouts.admin')
@section('title','Homepage Carousel')

@push('styles')
<style>
.cc-shell{max-width:1180px;margin:0 auto;padding:16px 8px 38px;color:#173d4c}
.cc-shell h1{font-size:clamp(1.6rem,3vw,2.3rem);margin:0 0 8px}.cc-intro{color:#56717d;margin-bottom:22px}
.cc-box{background:#fff;border:1px solid #d9e8ea;border-radius:16px;box-shadow:0 6px 22px rgba(8,42,58,.05);padding:22px;margin-bottom:22px}
.cc-box h2{font-size:1.25rem;margin:0 0 12px}.cc-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.cc-fields label{display:block;font-size:.91rem;font-weight:700;color:#274f5c}.cc-fields input:not([type=checkbox]),.cc-fields textarea,.cc-fields select{width:100%;padding:10px;border:1px solid #bed3d9;border-radius:8px;background:#fff;margin-top:5px;max-width:100%}
.cc-fields textarea{min-height:75px}.cc-span{grid-column:1/-1}.cc-check{display:flex!important;align-items:center;gap:8px;font-size:.9rem}.cc-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
.cc-btn{border:0;border-radius:9px;background:#087f9c;color:white;padding:10px 16px;font:inherit;font-weight:750;cursor:pointer}.cc-btn.small{font-size:.85rem;padding:8px 12px}.cc-btn.secondary{background:#e7f2f4;color:#07566b}.cc-btn.danger{background:#a82435}.cc-top{display:flex;align-items:center;gap:20px;justify-content:space-between;flex-wrap:wrap}
.cc-card-title{font-weight:800;font-size:1.1rem}.cc-preview{width:190px;height:105px;object-fit:contain;background:#eef6f7;border-radius:9px;border:1px solid #d5e4e8}
.cc-errors{color:#b52333;background:#fff2f2;padding:14px;border-radius:9px;margin:12px 0}.cc-success{background:#eaf9f2;color:#145e3c;padding:12px;border-radius:9px;margin:12px 0}
.cc-grid-help{font-size:.82rem;color:#667d86;margin-top:8px}.cc-head{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
@media(max-width:760px){.cc-fields{grid-template-columns:1fr}.cc-span{grid-column:1}.cc-preview{width:140px;height:80px}}
</style>
@endpush

@section('content')
<div class="cc-shell">
    <h1>Homepage Carousel</h1>
    <p class="cc-intro">Edit any card independently, add new cards, delete selected cards, or change their order. Existing cards remain untouched unless you edit them.</p>
    @if(session('status'))<div class="cc-success">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="cc-errors"><strong>Please correct:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="cc-box">
        <h2>Add a new carousel card</h2>
        <form method="post" action="{{ route('admin.carousel.store') }}" enctype="multipart/form-data">
            @csrf
            @include('admin.homepage-carousel.fields', ['card'=>null])
            <div class="cc-actions"><button class="cc-btn" type="submit">Add New Card</button></div>
        </form>
    </section>
    <h2 style="margin:24px 0 14px">Existing cards ({{ $cards->count() }})</h2>
    @forelse($cards as $card)
    <section class="cc-box" id="card-{{ $card->id }}">
        <div class="cc-top">
            <div class="cc-head">
                @php
                    $preview = str_starts_with($card->image_path,'homepage-carousel/')
                        ? ($card->is_active ? route('homepage-carousel.image', ['card'=>$card, 'kind'=>'desktop']) : null)
                        : asset($card->image_path);
                @endphp
                @if($preview)<img class="cc-preview" src="{{ $preview }}" alt="Card {{ $loop->iteration }} preview">@endif
                <div><div class="cc-card-title">Card {{ $loop->iteration }} — {{ $card->title ?: 'WASMaN banner' }}</div><small>Internal ID {{ $card->id }} · {{ $card->is_active ? 'Visible' : 'Hidden' }}</small></div>
            </div>
            <div class="cc-actions">
                <form action="{{ route('admin.carousel.move',$card) }}" method="post">@csrf @method('PATCH')<input type="hidden" name="direction" value="up"><button class="cc-btn secondary small" type="submit" aria-label="Move up">↑ Up</button></form>
                <form action="{{ route('admin.carousel.move',$card) }}" method="post">@csrf @method('PATCH')<input type="hidden" name="direction" value="down"><button class="cc-btn secondary small" type="submit" aria-label="Move down">↓ Down</button></form>
            </div>
        </div>
        <details style="margin-top:14px"><summary style="cursor:pointer;font-weight:800;color:#087f9c">Update Card {{ $loop->iteration }}</summary>
            <form method="post" action="{{ route('admin.carousel.update',$card) }}" enctype="multipart/form-data" style="margin-top:18px">
                @csrf @method('PUT')
                @include('admin.homepage-carousel.fields',['card'=>$card])
                <div class="cc-actions"><button class="cc-btn" type="submit">Save changes to this card only</button></div>
            </form>
        </details>
        <div class="cc-actions" style="align-items:center">
            @if($card->versions->contains('kind','default'))
            <form action="{{ route('admin.carousel.restore-default',$card) }}" method="post"
                  onsubmit="return confirm('Restore this card to its original saved content? Current content will be saved in history.');">
                @csrf <button class="cc-btn secondary small" type="submit">↶ Restore Default</button>
            </form>
            @endif
            @if($card->versions->contains('kind','previous'))
            <details>
                <summary style="cursor:pointer;color:#087f9c;font-weight:700">Previous Versions ({{ $card->versions->where('kind','previous')->count() }})</summary>
                <div style="display:flex;flex-direction:column;gap:8px;margin-top:10px;max-height:260px;overflow:auto">
                    @foreach($card->versions->where('kind','previous')->take(20) as $version)
                        <form action="{{ route('admin.carousel.restore-version',[$card,$version]) }}" method="post"
                              onsubmit="return confirm('Restore this previous version of Card {{ $card->id }}? Current content will be saved.');">
                            @csrf
                            <button class="cc-btn secondary small" type="submit">Restore {{ $version->created_at->format('d M Y, H:i') }} — {{ \Illuminate\Support\Str::limit($version->snapshot['title'] ?: 'Banner', 35) }}</button>
                        </form>
                    @endforeach
                </div>
            </details>
            @endif
        </div>
        <p class="cc-grid-help">Restore Default returns to the initial saved card. Previous Versions lets you undo later edits. Restoring one card never modifies the others.</p>
        <form action="{{ route('admin.carousel.destroy',$card) }}" method="post" onsubmit="return confirm('Permanently delete ONLY this carousel card?');" style="margin-top:12px">
            @csrf @method('DELETE')<button class="cc-btn danger small" type="submit">Delete this card</button>
        </form>
    </section>
    @empty
    <div class="cc-box">There are no carousel cards. Add a new card above.</div>
    @endforelse
</div>
@endsection
