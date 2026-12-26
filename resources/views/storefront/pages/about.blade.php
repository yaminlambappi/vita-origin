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
        $categories = $serviceCategories ?? collect();
    @endphp

    {{-- 01. Brand Identity & Purpose Hero --}}
    <header class="about-hero editorial-section" data-family="water" aria-labelledby="about-hero-title">
        <span class="editorial-bg-word editorial-bg-word--hero" aria-hidden="true">STORY</span>
        <div class="swell" aria-hidden="true"></div>
        <div class="container-page about-hero-grid">
            <div class="about-hero-copy" data-reveal>
                <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> About {{ $store->brand_name }}</p>
                <h1 id="about-hero-title">{!! !empty($page->sections['hero_headline']) ? e($page->sections['hero_headline']) : 'Crafted for <em>pure vitality.</em>' !!}</h1>
                <p class="lead">
                    {{ $page->summary ?: ($studio?->hero_body ?: 'Vita-Origin produces packaged drinking water, electrolyte drinks, and fruit juice for wholesale, retail, and hospitality partners.') }}
                </p>
                <nav class="about-jump-bar" aria-label="On this page">
                    <a href="#studio" class="pill pill-ghost"><x-storefront.liquid-icon name="droplet"/> Brand purpose</a>
                    <a href="#about-portfolio" class="pill pill-ghost"><x-storefront.liquid-icon name="waves"/> Beverage portfolio</a>
                    <a href="#about-quality" class="pill pill-ghost"><x-storefront.liquid-icon name="shield"/> Quality philosophy</a>
                    <a href="#partnerships" class="pill"><x-storefront.liquid-icon name="out"/> Partner with us</a>
                </nav>
            </div>

            <div class="about-hero-stage" aria-hidden="true" data-reveal>
                <div class="about-trio-composition">
                    <img src="{{ asset('liquid/water.webp') }}" alt="" class="about-bottle about-bottle-water" loading="eager">
                    <img src="{{ asset('liquid/electrolyte.webp') }}" alt="" class="about-bottle about-bottle-electrolyte" loading="lazy">
                    <img src="{{ asset('liquid/juice.webp') }}" alt="" class="about-bottle about-bottle-juice" loading="lazy">
                </div>
            </div>
        </div>
    </header>

    {{-- 02. Brand Story & Purpose --}}
    @if ($hasStudio)
        <section class="scene about-story" aria-labelledby="studio" data-palette="daylight">
            <div class="container-page about-story-grid">
                <header class="about-studio-note" data-reveal>
                    <p class="eyebrow"><x-storefront.liquid-icon name="droplet"/> Brand Identity &amp; Purpose</p>
                    <h2 id="studio">{{ $page->title ?: 'Our story' }} — <em>clarity first.</em></h2>
                    <p class="lead">{{ !empty($page->sections['story_lead']) ? $page->sections['story_lead'] : 'Every bottle we produce is guided by operational discipline, transparent product information, and dependable supply for our commercial partners.' }}</p>
                </header>
                <div class="about-editorial-spread" data-reveal>
                    <div class="prose-vita-origin about-manuscript" data-reading-body>
                        {{ $reading['html'] }}
                        @if ($studio?->intro)
                            <p class="about-practice">{{ $studio->intro }}</p>
                        @endif
                    </div>
                    <div class="about-pillars-grid">
                        <article class="about-pillar-card">
                            <span class="about-pillar-icon"><x-storefront.liquid-icon name="water"/></span>
                            <h3>Focused Beverage Craft</h3>
                            <p>Dedicated to three core refreshment categories — drinking water, electrolyte drinks, and fruit juices — built for everyday consumption.</p>
                        </article>
                        <article class="about-pillar-card">
                            <span class="about-pillar-icon"><x-storefront.liquid-icon name="shield"/></span>
                            <h3>Verified Information Only</h3>
                            <p>We publish only approved product specifications and label facts, confirming all commercial terms and pack schedules in writing.</p>
                        </article>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- 03. Beverage Portfolio --}}
    @if($categories->isNotEmpty())
        <section id="about-portfolio" class="families-showcase" aria-labelledby="about-portfolio-heading">
            <div class="container-page">
                <header class="section-editorial-head" data-reveal>
                    <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Beverage Portfolio</p>
                    <h2 id="about-portfolio-heading">Three families, one standard of <em>care.</em></h2>
                    <p class="lead">Each beverage family is formulated, bottled, and lot-coded for distinct consumption occasions and distribution channels.</p>
                </header>
                <div class="moments-triptych">
                    @foreach($categories as $index => $category)
                        @php($slug = $category->slug)
                        <article class="moment-panel" data-family="{{ $slug }}" data-reveal>
                            <div class="moment-panel-backdrop" aria-hidden="true"></div>
                            <div class="moment-panel-top">
                                <span class="moment-time-chip"><x-storefront.liquid-icon :name="$slug"/> {{ $category->name }}</span>
                                <span class="moment-number">0{{ $index + 1 }}</span>
                            </div>
                            @if(in_array($slug, ['water','electrolyte','juice'], true))
                                <div class="moment-panel-bottle-wrap" aria-hidden="true">
                                    <img src="{{ asset('liquid/'.$slug.'.webp') }}" alt="" loading="lazy" class="moment-panel-bottle">
                                </div>
                            @endif
                            <div class="moment-panel-body">
                                <h3>{{ $category->name }} <em>range.</em></h3>
                                <p>{{ $category->summary }}</p>
                                <ul class="moment-tags" aria-label="{{ $category->name }} products">
                                    @foreach($category->services->take(3) as $prod)
                                        <li>{{ $prod->name }}</li>
                                    @endforeach
                                </ul>
                                <a class="moment-link" href="{{ route('storefront.products.index', ['family' => $slug]) }}">
                                    Explore {{ strtolower($category->name) }} <x-storefront.liquid-icon name="next"/>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 04. Manufacturing & Quality Philosophy --}}
    <section id="about-quality" class="origin-story" aria-labelledby="about-quality-heading">
        <div class="container-page">
            <div class="origin-grid">
                <div class="origin-visual" data-reveal>
                    <div class="origin-vessel">
                        <div class="origin-liquid-aura" aria-hidden="true"></div>
                        <img src="{{ $page->sections['quality_image_url'] ?? asset('liquid/filling.webp') }}" width="960" height="640" loading="lazy" alt="Illustration of beverage treatment tank, laboratory glassware, and filling line">
                    </div>
                </div>
                <div class="origin-narrative" data-reveal>
                    <p class="eyebrow"><x-storefront.liquid-icon name="flask"/> Manufacturing &amp; Quality Philosophy</p>
                    <h2 id="about-quality-heading">Controlled from input to <em>release.</em></h2>
                    <p class="lead">{{ !empty($page->sections['quality_lead']) ? $page->sections['quality_lead'] : ('Quality assurance at ' . $store->brand_name . ' is built into the operational workflow rather than treated as an afterthought.') }}</p>
                    <ol class="origin-pillars">
                        <li>
                            <span class="origin-step-num">01</span>
                            <div>
                                <h3>Raw Material &amp; Packaging Qualification</h3>
                                <p>Incoming ingredients, water inputs, bottles, and closures are received against supplier specifications and held in quarantine until verified.</p>
                            </div>
                        </li>
                        <li>
                            <span class="origin-step-num">02</span>
                            <div>
                                <h3>Batch Execution &amp; Lot Genealogy</h3>
                                <p>Production orders snapshot approved formulations and record input lots, in-process checks, and output codes for forward and backward traceability.</p>
                            </div>
                        </li>
                        <li>
                            <span class="origin-step-num">03</span>
                            <div>
                                <h3>Independent QA Disposition</h3>
                                <p>Production completion never auto-releases stock. Only authorized quality assurance review releases finished lots for sales allocation.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- 05. Business Vision & Values --}}
    <section id="about-values" class="scene values-section" aria-labelledby="values-heading">
        <div class="container-page">
            <header class="section-editorial-head" data-reveal>
                <p class="eyebrow"><x-storefront.liquid-icon name="spark"/> Business Vision &amp; Values</p>
                <h2 id="values-heading">{!! !empty($page->sections['values_headline']) ? e($page->sections['values_headline']) : 'Built on commercial <em>trust.</em>' !!}</h2>
            </header>
            <div class="values-grid">
                <article class="value-card" data-reveal>
                    <span class="value-index">01</span>
                    <h3>Traceable Accountability</h3>
                    <p>Every lot, pallet, and delivery links back to its production batch and quality release record.</p>
                </article>
                <article class="value-card" data-reveal>
                    <span class="value-index">02</span>
                    <h3>Honest Product Representation</h3>
                    <p>Product labels and public pages state only reviewed, factual specifications — never unverified claims.</p>
                </article>
                <article class="value-card" data-reveal>
                    <span class="value-index">03</span>
                    <h3>Reliable Partner Fulfilment</h3>
                    <p>FEFO stock rotation, clear shelf-life rules, and written commercial agreements support long-term distributor success.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- 06. Distribution & Partnership Opportunities --}}
    @include('storefront.partials.partner')
@endsection
