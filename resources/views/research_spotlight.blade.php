<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="WASMaN Research Spotlight showcases research by women across aquatic science, mentorship, policy, advocacy, collaboration and networking.">
    <title>Research Spotlight | WASMaN</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800|playfair-display:600,700" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/research_spotlight.css') }}">
</head>
<body>

@include('components.heading')

<main class="spotlight-page">

    {{-- =========================================================
         HERO
    ========================================================= --}}
    <section class="spotlight-hero">
        <div class="spotlight-hero-glow spotlight-hero-glow-one"></div>
        <div class="spotlight-hero-glow spotlight-hero-glow-two"></div>

        <div class="spotlight-shell spotlight-hero-content">
            <div class="spotlight-hero-copy">
                <span class="spotlight-kicker">
                    <i class="fa-solid fa-microscope"></i>
                    WASMaN RESEARCH SPOTLIGHT
                </span>

                <h1>Research <span>Spotlight</span></h1>

                <p>
                    A focused platform showcasing the research of women working across
                    WASMaN's four focus areas, creating space to share knowledge,
                    strengthen visibility and inspire the next generation of women
                    in aquatic science and management.
                </p>

                <a href="#current-spotlight" class="spotlight-primary-btn">
                    View Current Spotlight
                    <i class="fa-solid fa-arrow-down"></i>
                </a>
            </div>

            <div class="spotlight-hero-mark" aria-hidden="true">
                <i class="fa-solid fa-water"></i>
            </div>
        </div>
    </section>

    {{-- =========================================================
         FOUR FOCUS AREAS
    ========================================================= --}}
    <section class="spotlight-focus" aria-labelledby="focus-title">
        <div class="spotlight-shell">
            <div class="spotlight-section-heading spotlight-section-heading-centered">
                <span>OUR RESEARCH LENS</span>
                <h2 id="focus-title">Four Focus Areas. One Spotlight.</h2>
                <p>
                    Each Research Spotlight connects featured work to the core areas
                    that guide WASMaN's research, learning, advocacy and professional network.
                </p>
            </div>

            <div class="spotlight-focus-grid">
                <article class="spotlight-focus-card">
                    <span class="focus-number">01</span>
                    <div class="focus-icon"><i class="fa-solid fa-microscope"></i></div>
                    <h3>Research &amp; Scientific Innovation</h3>
                    <p>Highlighting research, evidence and ideas that advance aquatic science and sustainable resource management.</p>
                </article>

                <article class="spotlight-focus-card">
                    <span class="focus-number">02</span>
                    <div class="focus-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    <h3>Capacity Building &amp; Mentorship</h3>
                    <p>Sharing knowledge and experiences that strengthen skills, professional growth and pathways for women and girls.</p>
                </article>

                <article class="spotlight-focus-card">
                    <span class="focus-number">03</span>
                    <div class="focus-icon"><i class="fa-solid fa-bullhorn"></i></div>
                    <h3>Policy &amp; Advocacy</h3>
                    <p>Bringing research into conversations that strengthen visibility, representation and evidence-informed action.</p>
                </article>

                <article class="spotlight-focus-card">
                    <span class="focus-number">04</span>
                    <div class="focus-icon"><i class="fa-solid fa-people-group"></i></div>
                    <h3>Collaboration &amp; Network</h3>
                    <p>Connecting researchers, professionals, students and institutions through shared learning and meaningful exchange.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- =========================================================
         CURRENT RESEARCH SPOTLIGHT
    ========================================================= --}}
{{-- =========================================================
         FEATURED RESEARCH ARTICLE — FETU AFAHYE
    ========================================================= --}}
    @if($currentSpotlight)
    <section class="spotlight-publication" id="featured-article" aria-labelledby="publication-title">
        <div class="spotlight-shell">
            <div class="spotlight-section-heading spotlight-section-heading-centered">
                <span>FEATURED RESEARCH ARTICLE</span>
                <h2 id="publication-title">{{ $currentSpotlight->heading }}</h2>
                <p>{{ $currentSpotlight->intro }}</p>
            </div>
            <article class="spotlight-publication-card">
                <a class="spotlight-publication-cover" href="{{ route('home-spotlights.flyer', $currentSpotlight) }}" target="_blank" rel="noopener noreferrer" aria-label="View research summary flyer">
                    <img src="{{ route('home-spotlights.flyer', $currentSpotlight) }}" alt="Research flyer: {{ $currentSpotlight->title }}" loading="lazy">
                    <span class="spotlight-publication-cover-caption"><i class="fa-regular fa-image"></i> View summary flyer</span>
                </a>
                <div class="spotlight-publication-info">
                    <span class="spotlight-publication-tag"><i class="fa-solid fa-book-open-reader"></i> RESEARCH SPOTLIGHT · FEATURED ARTICLE</span>
                    <h3>{{ $currentSpotlight->title }}</h3>
                    <p class="spotlight-publication-authors"><i class="fa-solid fa-user-pen"></i> {{ $currentSpotlight->authors }}</p>
                    <p class="spotlight-publication-summary">{{ $currentSpotlight->description }}</p>
                    <p class="spotlight-flyer-separate-note">The summary flyer and the full article are available separately.</p>
                    <div class="spotlight-publication-actions">
                        <a class="spotlight-publication-flyer-download" href="{{ route('home-spotlights.flyer', ['spotlight' => $currentSpotlight, 'download' => 1]) }}"><i class="fa-solid fa-image"></i> Download Summary Flyer</a>
                        <a class="spotlight-publication-read" href="{{ route('home-spotlights.article', $currentSpotlight) }}" target="_blank" rel="noopener noreferrer"><i class="fa-regular fa-file-pdf"></i> Read Full Article</a>
                        <a class="spotlight-publication-download" href="{{ route('home-spotlights.article', ['spotlight' => $currentSpotlight, 'download' => 1]) }}"><i class="fa-solid fa-download"></i> Download Full Article PDF</a>
                    </div>
                </div>
            </article>
        </div>
    </section>
    @else
    <section class="spotlight-publication" id="featured-article" aria-labelledby="publication-title">
        <div class="spotlight-shell">
            <div class="spotlight-section-heading spotlight-section-heading-centered">
                <span>FEATURED RESEARCH ARTICLE</span>
                <h2 id="publication-title">Explore the Research Behind the Spotlight</h2>
                <p>Discover the evidence, traditions and community perspectives behind our featured Research Spotlight.</p>
            </div>

            <article class="spotlight-publication-card">
                <a class="spotlight-publication-cover"
                   href="{{ asset('pics_vids/research-spotlight/fetu-afahye-research-flyer.png') }}"
                   target="_blank" rel="noopener noreferrer"
                   aria-label="View the Fetu Afahye research summary flyer">
                    <img src="{{ asset('pics_vids/research-spotlight/fetu-afahye-research-flyer.png') }}"
                         alt="WASMaN Research Spotlight article flyer about Fetu Afahye, lagoon stewardship and sanitation"
                         loading="lazy">
                    <span class="spotlight-publication-cover-caption"><i class="fa-regular fa-file-pdf"></i> View summary flyer</span>
                </a>

                <div class="spotlight-publication-info">
                    <span class="spotlight-publication-tag"><i class="fa-solid fa-book-open-reader"></i> RESEARCH SPOTLIGHT · FEATURED ARTICLE</span>
                    <h3>What Fetu Afahye Reveals About Lagoon Stewardship and Sanitation</h3>
                    <p class="spotlight-publication-authors"><i class="fa-solid fa-user-pen"></i> Ms Cindy Owusu &amp; Dr. Alberta Sagoe</p>
                    <p class="spotlight-publication-summary">
                        Explore how Cape Coast’s Fetu Afahye connects cultural tradition, temporary fishing restrictions and communal clean-up at the Fosu Lagoon. Through photographs and videos, the article documents immediate improvements in visible surface litter, while highlighting the need for year-round sanitation and continued ecological monitoring.
                    </p>
                    <div class="spotlight-publication-insights" aria-label="Research themes">
                        <span><i class="fa-solid fa-water"></i> Lagoon stewardship</span>
                        <span><i class="fa-solid fa-people-group"></i> Community action</span>
                        <span><i class="fa-solid fa-microscope"></i> Ecological monitoring</span>
                    </div>
                    <p class="spotlight-publication-note">A cleaner-looking lagoon is not, by itself, proof of improved water quality or fish biodiversity.</p>
                    <p class="spotlight-flyer-separate-note">The summary flyer and the full article are available separately.</p>
                    <div class="spotlight-publication-actions">
                        <a class="spotlight-publication-flyer-download" href="{{ asset('pics_vids/research-spotlight/fetu-afahye-research-flyer.png') }}" download="WASMaN-Fetu-Afahye-Research-Summary-Flyer.png">
                            <i class="fa-solid fa-image"></i> Download Summary Flyer
                        </a>
                        <a class="spotlight-publication-read" href="{{ asset('resources/research-spotlight/fetu-afahye-lagoon-stewardship-and-sanitation.pdf') }}" target="_blank" rel="noopener noreferrer">
                            <i class="fa-regular fa-file-pdf"></i> Read Full Article <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                        <a class="spotlight-publication-download" href="{{ asset('resources/research-spotlight/fetu-afahye-lagoon-stewardship-and-sanitation.pdf') }}" download="WASMaN-Fetu-Afahye-Research-Spotlight.pdf">
                            <i class="fa-solid fa-download"></i> Download Full Article PDF
                        </a>
                    </div>
                </div>
            </article>
        </div>
    </section>

    @endif

    {{-- =========================================================
         PREVIOUS SPOTLIGHTS
         Keep this compact. Add event cards here after each edition.
    ========================================================= --}}
    <section class="previous-spotlights">
        <div class="spotlight-shell">
            <div class="archive-heading"><div><span>SPOTLIGHT ARCHIVE</span><h2>Previous Research Spotlights</h2></div>
                <p>Explore previously featured research publications and download their resources.</p></div>
            @if($previousSpotlights->isNotEmpty() || $currentSpotlight)
                <div class="spotlight-archive-grid">
                    @foreach($previousSpotlights as $item)
                    <article class="spotlight-archive-card">
                        <a href="{{ route('home-spotlights.flyer', $item) }}" target="_blank" rel="noopener noreferrer"><img src="{{ route('home-spotlights.flyer', $item) }}" loading="lazy" alt="Research flyer: {{ $item->title }}"></a>
                        <div class="spotlight-archive-body">
                            <h3>{{ $item->title }}</h3><p><strong>{{ $item->authors }}</strong></p><p>{{ $item->description }}</p>
                            <div class="spotlight-archive-links">
                                <a href="{{ route('home-spotlights.article', $item) }}" target="_blank" rel="noopener noreferrer">Read PDF</a>
                                <a href="{{ route('home-spotlights.article', ['spotlight' => $item, 'download' => 1]) }}">Download PDF</a>
                            </div>
                        </div>
                    </article>
                    @endforeach
                    @if($currentSpotlight)
                    <article class="spotlight-archive-card">
                        <a href="{{ asset('pics_vids/research-spotlight/fetu-afahye-research-flyer.png') }}" target="_blank" rel="noopener noreferrer"><img src="{{ asset('pics_vids/research-spotlight/fetu-afahye-research-flyer.png') }}" loading="lazy" alt="Fetu Afahye research summary flyer"></a>
                        <div class="spotlight-archive-body">
                            <h3>What Fetu Afahye Reveals About Lagoon Stewardship and Sanitation</h3>
                            <p><strong>Ms Cindy Owusu &amp; Dr. Alberta Sagoe</strong></p>
                            <p>Explore the connections between cultural tradition, lagoon stewardship and community sanitation at Fosu Lagoon.</p>
                            <div class="spotlight-archive-links">
                                <a href="{{ asset('resources/research-spotlight/fetu-afahye-lagoon-stewardship-and-sanitation.pdf') }}" target="_blank" rel="noopener noreferrer">Read PDF</a>
                                <a href="{{ asset('resources/research-spotlight/fetu-afahye-lagoon-stewardship-and-sanitation.pdf') }}" download>Download PDF</a>
                            </div>
                        </div>
                    </article>
                    @endif
                </div>
            @else
                <div class="archive-empty"><i class="fa-regular fa-folder-open"></i><div><strong>Our archive begins with the maiden edition.</strong><span>More research features will appear here as they are published.</span></div></div>
            @endif
        </div>
    </section>

</main>

    @include('components.web-analytics')
</body>
</html>
