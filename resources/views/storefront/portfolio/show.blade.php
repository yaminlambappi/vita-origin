@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'case')

@section('content')
    <article>
        <section class="scene room-open room-ink" data-palette="ink" aria-labelledby="case-title">
            <div class="container-page room-open-grid">
                <p class="eyebrow"><a href="{{ route('storefront.portfolio') }}">Portfolio</a></p>
                <h1 id="case-title" class="room-title is-narrow">{{ $project->title }}</h1>
                <p class="room-lead">{{ $project->summary }}</p>
            </div>
            <div class="room-measure" aria-hidden="true"><x-storefront.signature :text="$project->title" /></div>
        </section>

        @if ($project->coverUrl())
            <section class="scene" data-palette="paper">
                <div class="container-page py-10">
                    <figure class="specimen-frame" data-resolve>
                        <img src="{{ $project->coverUrl() }}" alt="{{ $project->title }}" width="1600" height="800" fetchpriority="high">
                        <x-storefront.quadtree :seed="$project->slug" />
                        <figcaption><span>Plate</span><span>{{ $project->title }}</span></figcaption>
                    </figure>
                </div>
            </section>
        @else
            <section class="scene" data-palette="paper">
                <div class="container-page py-8">
                    <canvas class="article-field" data-contour="{{ $project->slug }}" data-contour-levels="-0.7 -0.2 0.3 0.8" aria-hidden="true"></canvas>
                </div>
            </section>
        @endif

        <section class="scene service-body" data-palette="paper" aria-label="Case narrative">
            <div class="container-page service-anatomy">
                <div class="case-narrative">
                    @foreach (['problem' => 'Problem', 'solution' => 'Solution', 'implementation' => 'Technical implementation'] as $field => $label)
                        @if ($project->{$field})
                            <section id="case-{{ $field }}">
                                <p class="mono chapter-no" data-anchor></p>
                                <h2 class="chapter-title" style="font-size:clamp(2rem,3.5vw,3.2rem)">{{ $label }}</h2>
                                <p class="case-prose whitespace-pre-line">{{ $project->{$field} }}</p>
                            </section>
                        @endif
                    @endforeach
                    @if ($project->features)
                        <section id="case-features">
                            <p class="mono chapter-no"></p>
                            <h2 class="chapter-title" style="font-size:clamp(2rem,3.5vw,3.2rem)">Key features</h2>
                            <ul class="cut-list">
                                @foreach ($project->features as $feature)<li data-anchor>{{ $feature }}</li>@endforeach
                            </ul>
                        </section>
                    @endif
                </div>
                <aside class="service-side">
                    @if ($project->problem || $project->solution || $project->implementation || $project->features)
                        <nav class="case-index" aria-label="Project chapters">
                            @foreach (['problem' => 'Problem', 'solution' => 'Solution', 'implementation' => 'Technical implementation'] as $field => $label)
                                @if ($project->{$field})<a href="#case-{{ $field }}">{{ $label }}</a>@endif
                            @endforeach
                            @if ($project->features)<a href="#case-features">Key features</a>@endif
                        </nav>
                    @endif
                    @if ($project->stack)
                        <p class="mono">Stack</p>
                        <p class="service-price">{{ implode(', ', $project->stack) }}</p>
                    @endif
                    @unless ($project->is_private)
                        <div class="case-links">
                            @if ($project->live_url)<a class="text-link" href="{{ $project->live_url }}" rel="noopener">Live site</a>@endif
                            @if ($project->github_url)<a class="text-link" href="{{ $project->github_url }}" rel="noopener">Source</a>@endif
                        </div>
                    @else
                        <p class="service-price">{{ $studioCopy['portfolio_private_note'] }}</p>
                    @endunless
                </aside>
            </div>
        </section>

        @if ($project->galleryUrls())
            <section class="scene exhibition" data-palette="ink" aria-labelledby="plates-heading">
                <div class="container-page">
                    <h2 id="plates-heading" class="chapter-title">Plates</h2>
                    <div class="case-gallery" data-case-gallery>
                        @foreach ($project->galleryUrls() as $url)
                            <a href="{{ $url }}" aria-label="Enlarge {{ $project->title }} image {{ $loop->iteration }}" data-resolve>
                                <img src="{{ $url }}" alt="{{ $project->title }} — plate {{ $loop->iteration }}" loading="lazy">
                                <x-storefront.quadtree :seed="$project->slug.'-'.$loop->iteration" />
                            </a>
                        @endforeach
                        <dialog class="case-viewer" aria-label="{{ $project->title }} image viewer">
                            <form method="dialog"><button class="transmit transmit-light" autofocus><span>Close</span><i aria-hidden="true"></i></button></form>
                            <img alt="{{ $project->title }}">
                        </dialog>
                    </div>
                </div>
            </section>
        @endif
    </article>
@endsection
