{{-- Administrator-managed documents grouped by category. Existing legacy library remains untouched. --}}
<section class="category-library" id="managed-knowledge-library">
    <div class="content-container">
        <div class="section-title">
            <span class="section-label">WASMaN KNOWLEDGE BITES</span>
            <h2>Latest Resources by Knowledge Area</h2>
            <p>Browse newly published Knowledge Bites in the five established areas and any additional categories.</p>
        </div>
        @php $featuredBites = $publishedBites->where('is_featured', true); @endphp
        @if($featuredBites->isNotEmpty())
            <section id="kb-featured-resources" style="margin-bottom:35px;padding:22px;border:2px solid #0b8295;border-radius:16px;background:#f0fafb">
                <div class="section-title" style="margin-bottom:18px;text-align:left">
                    <span class="section-label">FEATURED KNOWLEDGE BITES</span>
                    <h2 style="margin:6px 0">Featured Resources</h2>
                    <p>Selected resources highlighted by WASMaN.</p>
                </div>
                <div class="kb-document-grid">
                    @foreach($featuredBites as $document)
                        <article class="kb-document-card">
                            <div class="kb-document-icon"><i class="fa-solid fa-star" aria-hidden="true"></i></div>
                            <div class="kb-document-info">
                                <span>FEATURED · {{ $document->category }}</span>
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
        @endif
        <div class="knowledge-category-grid" style="margin-bottom:28px">
            @foreach($managedCategories as $category)
                @php $documents = $publishedBites->where('category', $category->name); @endphp
                <a href="#kb-managed-{{ $category->slug }}">
                    <div class="category-icon"><i class="fa-solid fa-folder-open"></i></div>
                    <strong>{{ $category->name }}</strong>
                    <small>{{ $documents->count() }} uploaded {{ \Illuminate\Support\Str::plural('resource', $documents->count()) }}</small>
                </a>
            @endforeach
        </div>
        @foreach($managedCategories as $category)
            @php $documents = $publishedBites->where('category', $category->name); @endphp
            <section class="kb-category-section" id="kb-managed-{{ $category->slug }}">
                <div class="kb-category-heading">
                    <div class="kb-category-heading-icon"><i class="fa-solid fa-folder-open"></i></div>
                    <div><span>KNOWLEDGE AREA</span><h3>{{ $category->name }}</h3><p>{{ $documents->count() }} uploaded resources</p></div>
                    <a href="#managed-knowledge-library">Back to categories <i class="fa-solid fa-arrow-up"></i></a>
                </div>
                @if($documents->isNotEmpty())
                    <div class="kb-document-grid">
                        @foreach($documents as $document)
                            <article class="kb-document-card">
                                <div class="kb-document-icon"><i class="fa-solid fa-file-pdf"></i></div>
                                <div class="kb-document-info">
                                    <span>WASMaN KNOWLEDGE BITE</span>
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
                @else
                    <p>No new documents published in this category yet.</p>
                @endif
            </section>
        @endforeach
    </div>
</section>
