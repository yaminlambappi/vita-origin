@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'about')

@section('content')
    @if ($preview)
        <div class="draft-banner"><div class="container-page">Draft — this page is only visible to signed-in staff.</div></div>
    @endif
    @php
        $reading = \App\Support\Markdown::indexed($page->body);
        $hasStudio = filled($page->body) || filled($studio?->intro);
        $hasSkills = $skills->isNotEmpty();
        $photoUrl = $profile?->photoUrl();
    @endphp

    <header class="scene about-cover studio-editorial-cover" data-palette="ink">
        <div class="container-page about-cover-grid">
            <div class="about-cover-copy">
                <p class="eyebrow">{{ $studioCopy['about_eyebrow'] }}</p>
                <h1>{{ $page->title }}</h1>
                @if ($page->summary)<p class="about-deck">{{ $page->summary }}</p>@endif
            </div>
            <div class="about-specimen">
                <x-storefront.thread-study cycle />
            </div>
            <nav class="about-contents" aria-label="On this page">
                @if ($hasStudio)<a href="#studio"><span>The studio</span> <i aria-hidden="true">↓</i></a>@endif
                @if ($hasSkills)<a href="#stack-heading"><span>Expertise</span> <i aria-hidden="true">↓</i></a>@endif
                <a href="#about-close"><span>Book a call</span> <i aria-hidden="true">↓</i></a>
            </nav>
        </div>
    </header>

    @include('storefront.partials.studio-essay')

    @if ($hasStudio)
        <section class="scene about-story" aria-labelledby="studio" data-palette="daylight">
            <div class="container-page about-story-grid">
                <header class="about-studio-note" data-chapter-arrival>
                    <p class="eyebrow">The studio</p>
                    <h2 id="studio">{{ $studioCopy['about_studio_title'] }}</h2>
                    @if (count($reading['headings']) > 1)
                        <nav aria-label="Studio chapters">
                            @foreach ($reading['headings'] as $id => $label)
                                <a href="#{{ $id }}">{{ $label }}</a>
                            @endforeach
                        </nav>
                    @endif
                </header>
                <div class="about-editorial-spread">
                    <div class="prose-vita-origin about-manuscript" data-reading-body>
                        {{ $reading['html'] }}
                        @if ($studio?->intro)<p class="about-practice">{{ $studio->intro }}</p>@endif
                    </div>
                    <aside class="about-editorial-media" aria-label="From the studio">
                        @if ($photoUrl)
                            <figure data-chapter-arrival>
                                <img src="{{ $photoUrl }}" alt="{{ $profile->name }}" width="640" height="800" loading="lazy" decoding="async">
                                <figcaption>
                                    <strong>{{ $profile->name }}</strong>
                                    @if ($profile->title)<span>{{ $profile->title }}</span>@endif
                                    <a href="{{ route('storefront.portfolio') }}">Engineer portfolio <span aria-hidden="true">↗</span></a>
                                </figcaption>
                            </figure>
                        @endif
                        @if (filled($studioCopy['studio_film_url']))
                        <figure class="about-editorial-film" data-chapter-arrival>
                            <video controls playsinline preload="none" aria-label="{{ $studioCopy['studio_film_title'] }}" @if (filled($studioCopy['studio_film_poster'])) poster="{{ url($studioCopy['studio_film_poster']) }}" @endif width="1200" height="508">
                                <source src="{{ url($studioCopy['studio_film_url']) }}">
                            </video>
                            <figcaption>
                                <strong>{{ $studioCopy['studio_film_title'] }}</strong>
                                <span>{{ $studioCopy['studio_film_caption'] }}</span>
                            </figcaption>
                        </figure>
                        @endif
                    </aside>
                </div>
            </div>
        </section>
    @endif

    @if ($hasSkills)
        <section class="scene about-expertise" data-palette="ink" aria-labelledby="stack-heading">
            <div class="container-page">
                <p class="eyebrow">Technology</p>
                <h2 id="stack-heading">{{ $studioCopy['about_expertise_title'] }}</h2>
                <dl class="about-skills">
                    @foreach ($skills as $category => $items)
                        <div class="about-skill">
                            <dt><span class="mono" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>{{ $category }}</dt>
                            <dd><ul>
                                @foreach ($items as $skill)<li>{{ $skill->name }}</li>@endforeach
                            </ul></dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
    @endif

    <section class="scene about-inquiry" aria-labelledby="about-close">
        <div class="container-page">
            <h2 id="about-close">{{ $studioCopy['inquiry_title'] }}</h2>
            <div>
                <p>{{ $studioCopy['about_cta_body'] }}</p>
                <a href="{{ route('storefront.inquiry') }}" class="transmit"><span>{{ $studioCopy['inquiry_title'] }}</span><i aria-hidden="true"></i></a>
            </div>
        </div>
    </section>
@endsection
