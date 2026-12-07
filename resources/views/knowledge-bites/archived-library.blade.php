{{-- Every published uploaded Knowledge Bite remains discoverable by its category,
     including the Latest and Previous five. Those sections are highlights, not exclusions.
     This partial is rendered INSIDE the existing KNOWLEDGE BITE LIBRARY section. --}}
@php
    $libraryKnowledgeBites = $publishedBites->values();
    $libraryByCategory = $libraryKnowledgeBites->groupBy(function ($bite) {
        $name = trim((string) ($bite->category ?? ''));
        return $name !== '' ? $name : 'Other Knowledge Bites';
    });
@endphp
@if($libraryKnowledgeBites->isNotEmpty())
    <div id="knowledge-bite-uploaded-archive" style="margin-top:36px">
        <div class="section-title">
            <span class="section-label">KNOWLEDGE BITE LIBRARY</span>
            <h2>Uploaded WASMaN Knowledge Bites</h2>
            <p>All published documents remain available under their knowledge areas, including those highlighted in Latest and Previous Knowledge Bites.</p>
        </div>
        <nav aria-label="Uploaded Knowledge Bite categories" class="knowledge-category-grid" style="margin-bottom:28px">
            @foreach($libraryByCategory as $categoryName => $documents)
                <a href="#kb-uploaded-{{ \Illuminate\Support\Str::slug($categoryName) }}">
                    <div class="category-icon"><i class="fa-solid fa-folder-open" aria-hidden="true"></i></div>
                    <strong>{{ $categoryName }}</strong>
                    <small>{{ $documents->count() }} {{ \Illuminate\Support\Str::plural('document', $documents->count()) }}</small>
                </a>
            @endforeach
        </nav>
        @foreach($libraryByCategory as $categoryName => $documents)
            <section class="kb-category-section" id="kb-uploaded-{{ \Illuminate\Support\Str::slug($categoryName) }}">
                <div class="kb-category-heading">
                    <div class="kb-category-heading-icon"><i class="fa-solid fa-folder-open" aria-hidden="true"></i></div>
                    <div>
                        <span>KNOWLEDGE AREA</span>
                        <h3>{{ $categoryName }}</h3>
                        <p>{{ $documents->count() }} published {{ \Illuminate\Support\Str::plural('document', $documents->count()) }}</p>
                    </div>
                    <a href="#knowledge-bite-uploaded-archive">Back to categories <i class="fa-solid fa-arrow-up" aria-hidden="true"></i></a>
                </div>
                <div class="kb-document-grid">
                    @foreach($documents as $document)
                        <article class="kb-document-card">
                            <div class="kb-document-icon"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i></div>
                            <div class="kb-document-info">
                                <span>WASMaN KNOWLEDGE BITE @if($document->is_featured) · FEATURED @endif</span>
                                <h4>{{ $document->title }}</h4>
                                <p>{{ $document->description }}</p>
                            </div>
                            <div class="kb-document-actions">
                                <a href="{{ route('knowledge-bites.published.read', $document) }}" target="_blank" rel="noopener" class="kb-read">Read</a>
                                <a href="{{ route('knowledge-bites.published.download', $document) }}" class="kb-download">Download</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@else
    <p style="margin-top:24px">No uploaded Knowledge Bites are currently published. Unpublished items can be reviewed in the administrator dashboard.</p>
@endif
