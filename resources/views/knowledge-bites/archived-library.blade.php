{{-- Cards only. This partial belongs inside the existing category's
     .kb-document-grid; it MUST NOT create new category sections or headings. --}}
@foreach($documents as $document)
    <article class="kb-document-card">
        <div class="kb-document-icon"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i></div>
        <div class="kb-document-info">
            <span>WASMaN KNOWLEDGE BITE @if($document->is_featured) · FEATURED @endif</span>
            <h4>{{ $document->title }}</h4>
            <p>{{ $document->description }}</p>
        </div>
        <div class="kb-document-actions">
            <a href="{{ route('knowledge-bites.published.read', $document) }}" target="_blank" rel="noopener" class="kb-read"><i class="fa-regular fa-eye"></i> Read</a>
            <a href="{{ route('knowledge-bites.published.download', $document) }}" class="kb-download"><i class="fa-solid fa-download"></i> Download</a>
        </div>
    </article>
@endforeach
