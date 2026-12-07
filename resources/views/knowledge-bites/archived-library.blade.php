{{-- Uploaded publications older than the Latest card and the five Previous cards.
     The first six published uploads remain outside the archive; every older upload belongs here.
     This partial renders INSIDE the existing KNOWLEDGE BITE LIBRARY content container. --}}
@php
    $archivedKnowledgeBites = $publishedBites->slice(6);
    $archivedByCategory = $archivedKnowledgeBites->groupBy(fn ($bite) => $bite->category ?: 'Other Knowledge Bites');
@endphp
@if($archivedKnowledgeBites->isNotEmpty())
    <div id="knowledge-bite-uploaded-archive" style="margin-top:36px">
        <div class="section-title">
            <span class="section-label">KNOWLEDGE BITE LIBRARY</span>
            <h2>More Publications from WASMaN</h2>
            <p>Earlier uploaded Knowledge Bites are archived automatically under their knowledge areas.</p>
        </div>
        @foreach($archivedByCategory as $categoryName => $documents)
            <section class="kb-category-section" id="kb-archive-{{ \Illuminate\Support\Str::slug($categoryName) }}">
                <div class="kb-category-heading">
                    <div class="kb-category-heading-icon"><i class="fa-solid fa-folder-open"></i></div>
                    <div>
                        <span>KNOWLEDGE AREA</span>
                        <h3>{{ $categoryName }}</h3>
                        <p>{{ $documents->count() }} archived {{ \Illuminate\Support\Str::plural('document', $documents->count()) }}</p>
                    </div>
                    <a href="#browse-knowledge">Back to categories <i class="fa-solid fa-arrow-up"></i></a>
                </div>
                <div class="kb-document-grid">
                    @foreach($documents as $document)
                        <article class="kb-document-card">
                            <div class="kb-document-icon"><i class="fa-solid fa-file-pdf"></i></div>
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
@endif
