@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'studio')

@section('content')
    <div class="studio-opening" data-hero-track data-palette="daylight">
        <section class="scene origin reference-origin" aria-label="{{ $store->brand_name }} studio">
            <canvas class="chapter-contours" data-contour="Vita-Origin origin" data-contour-levels="-0.7 0 0.7" data-contour-period="580" aria-hidden="true"></canvas>
            <div class="studio-opening-masthead" aria-hidden="true">
                <div><span>{{ $studioCopy['brand_line'] }}</span><span>{{ $studioCopy['brand_line'] }}</span></div>
                <div><span>{{ $studio->hero_eyebrow }}</span><span>{{ $studio->hero_eyebrow }}</span></div>
            </div>
            <div class="origin-window" aria-hidden="true">
                @if ($videoUrl = $studio->heroVideoUrl())
                    <video class="origin-video" data-hero-video="{{ $videoUrl }}" @if (!$studio->hero_video_path && filled($studioCopy['studio_film_poster'])) poster="{{ url($studioCopy['studio_film_poster']) }}" @endif muted loop playsinline preload="none"></video>
                @endif
                <div class="origin-visual">
                    <div class="origin-media">
                        <x-storefront.thread-study cycle />
                    </div>
                </div>
            </div>
            <div class="studio-opening-stamp" aria-hidden="true">
                <img src="{{ $logoUrl }}" alt="" width="32" height="32">
                <span>{{ $studioCopy['studio_stamp'] }}</span>
            </div>
            <svg class="studio-opening-signature" viewBox="0 0 790 520" fill="none" aria-hidden="true" focusable="false">
                <path pathLength="1" d="M309 33C245 91 176 195 124 300C100 349 83 392 73 417C70 428 81 429 93 422C234 346 436 254 626 197C740 163 785 167 762 214C725 291 401 431 204 482M267 393C312 329 361 301 371 316C386 340 304 392 299 366C296 352 331 334 362 325C373 327 364 351 363 359C390 337 417 300 424 303C433 311 412 336 419 335C447 320 473 288 480 290C489 295 462 328 479 319C506 303 530 280 542 274C548 273 535 299 550 296C585 288 618 244 612 232C602 220 595 254 605 265C616 277 675 251 697 243" />
                <path pathLength="1" d="M61 463C148 447 280 413 417 366C530 326 662 297 759 288" />
            </svg>
            @if ($startingPrice !== null)
                <a class="origin-price" href="#offers">
                    <span class="origin-price-label">Starting price</span>
                    <svg class="origin-price-outline" viewBox="0 0 94 193" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                        <path d="M.5 20a4.5 4.5 0 0 1 4.5-4.5h36c5 0 7-2 10-5.5l5.5-6.5a9 9 0 0 1 7-3h25a5 5 0 0 1 5 5v182a5 5 0 0 1-5 5h-83a5 5 0 0 1-5-5Z" />
                    </svg>
                    <strong>${{ number_format($startingPrice) }}</strong>
                    <span class="origin-price-cta">
                        <span aria-hidden="true">↓</span>
                        View offers
                    </span>
                </a>
            @endif
            <a class="origin-scroll" href="#studio-story">{{ $studioCopy['home_explore'] }} <span aria-hidden="true">↓</span></a>
            <button type="button" class="hero-swipe" data-hero-lock aria-pressed="false" hidden>Tap to lock <span aria-hidden="true">↔</span></button>
        </section>
    </div>

    <section id="studio-story" class="scene studio-story-intro" data-palette="ink" aria-labelledby="studio-title">
        <canvas class="chapter-contours" data-contour="Vita-Origin story" data-contour-period="580" aria-hidden="true"></canvas>
        <div class="origin-copy container-page">
            <p class="eyebrow">{{ $studio->hero_eyebrow }}</p>
            @php
                $titleParts = explode(' ', trim($studio->hero_title ?? $store->brand_name), 2);
            @endphp
            <h1 id="studio-title" class="origin-title"><em>{{ $titleParts[0] }}</em>@isset($titleParts[1]) {{ $titleParts[1] }}@endisset</h1>
            <div class="origin-brief">
                @if (filled($studio->hero_body))<p>{{ $studio->hero_body }}</p>@endif
                <div class="origin-actions">
                    <a class="transmit" href="{{ route('storefront.inquiry') }}"><span>{{ $studio->cta_label }}</span><i aria-hidden="true"></i></a>
                    @if ($offers)<a class="text-link" href="#offers">{{ $studioCopy['home_offers_link'] }} <span aria-hidden="true">↓</span></a>@endif
                </div>
            </div>
        </div>
    </section>

    @include('storefront.partials.studio-essay')

    @if (filled($studioCopy['problem_title']) && filled($studioCopy['problem_body']))
    <section id="problem" class="scene problem-band" aria-labelledby="problem-heading">
        <div class="container-page problem-grid">
            <header class="section-intro" data-chapter-arrival>
                <p class="eyebrow">{{ $studioCopy['home_problem_label'] }}</p>
                <h2 id="problem-heading" class="chapter-title">{{ $studioCopy['problem_title'] }}</h2>
            </header>
            <div class="problem-copy">
                <p>{{ $studioCopy['problem_body'] }}</p>
                @if (filled($studioCopy['stakes_body']))<p>{{ $studioCopy['stakes_body'] }}</p>@endif
            </div>
        </div>
    </section>
    @endif

    @if ($studio->show_services && $serviceCategories->isNotEmpty())
        <section id="services" class="scene works service-catalogue" data-palette="paper" aria-labelledby="services-heading">
            <div class="container-page">
                <header class="works-head">
                    <h2 id="services-heading" class="works-title">{{ $studioCopy['services_home_title'] }}<span class="accent-stop">.</span></h2>
                    <p class="works-note">{{ str_replace(':service_count', ucfirst(\Illuminate\Support\Number::spell($serviceCategories->sum(fn ($category) => $category->services->count()))), $studioCopy['services_lead']) }}</p>
                    <a class="text-link" href="{{ route('storefront.services.index') }}">Full service directory <span aria-hidden="true">↗</span></a>
                </header>
                <div class="service-slider" data-service-slider data-gallery aria-labelledby="services-heading" role="region" aria-roledescription="carousel">
                    <div class="service-slider-tabs" role="group" aria-label="Filter services by category">
                        <button class="service-slider-tab is-active" type="button" data-gallery-filter data-service-filter="all" aria-pressed="true">All services</button>
                        @foreach ($serviceCategories as $category)
                            <button class="service-slider-tab" type="button" data-gallery-filter data-service-filter="{{ $category->slug }}" aria-pressed="false">{{ $category->name }}</button>
                        @endforeach
                    </div>
                    <div class="service-slider-track" data-service-track data-gallery-track>
                    @foreach ($serviceCategories as $category)
                        @foreach ($category->services as $service)
                            <article class="service-panel{{ $loop->parent->first && $loop->first ? ' is-active' : '' }}" data-service-panel data-gallery-slide data-category="{{ $category->slug }}">
                                <div class="service-panel-art">
                                    @if ($cover = $service->mediaItems()[0] ?? null)
                                        <x-storefront.catalog-media :item="$cover" :controls="false" class="service-panel-image" width="960" height="540" />
                                    @else
                                        <x-storefront.service-symbol :category="$service->icon ?: $category->slug" />
                                    @endif
                                </div>
                                <div class="service-panel-shade">
                                    <div class="service-panel-copy">
                                        <p class="eyebrow">{{ $category->name }}</p>
                                        <h3>{{ $service->name }}</h3>
                                        <p class="service-panel-summary">{{ $service->summary }}</p>
                                        @if ($service->is_price_public && $service->price_note)
                                            <p class="service-panel-summary">{{ $service->price_note }}</p>
                                        @endif
                                        <a class="service-panel-link" href="{{ $service->url() }}">Explore service <span aria-hidden="true">↗</span></a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    @endforeach
                    </div>
                    @include('storefront.partials.gallery-controls', ['item' => 'service'])
                </div>
            </div>
        </section>
    @endif

    @if (!empty($studioSections['start_here']))
    <section id="start-here" class="scene reasons route-section" data-palette="paper" aria-labelledby="router-heading">
        <div class="container-page">
            <header class="reasons-head">
                <p class="eyebrow">{{ $studioCopy['home_router_label'] }}</p>
                <h2 id="router-heading" class="chapter-title">{{ $studioCopy['router_title'] }}</h2>
            </header>
            <ul class="route-grid">
                @foreach ($studioSections['start_here'] as $choice)
                    <li>
                        <a href="{{ url($choice['url']) }}" class="route-choice">
                            @if (!empty($choice['image']))
                                <img src="{{ $studioImage($choice['image']) }}" alt="{{ $choice['title'] }}" width="640" height="640" loading="lazy">
                            @endif
                            <h3>{{ $choice['title'] }}</h3>
                            @if (!empty($choice['caption']))<p>{{ $choice['caption'] }}</p>@endif
                            <span class="route-arrow" aria-hidden="true">↗</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
    @endif

    @if ($studio->process_steps)
    <section class="scene method" data-palette="ink" aria-labelledby="process-heading">
        <div class="container-page">
            <header class="method-head">
                <p class="eyebrow">Method</p>
                <h2 id="process-heading" class="chapter-title">{{ $studioCopy['method_title'] }}</h2>
            </header>
            <ol class="method-track">
                @foreach ($studio->process_steps ?? [] as $step)
                    <li>
                        <span class="method-node" data-anchor aria-hidden="true"></span>
                        <span class="mono">Stage {{ sprintf('%02d', $loop->iteration) }}</span>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['body'] }}</p>
                        @if (! empty($step['timeframe']))<p class="mono">{{ $step['timeframe'] }}</p>@endif
                    </li>
                @endforeach
            </ol>
            @if (in_array('how-we-work', $publishedPages, true))
                <a class="text-link" href="{{ url('/how-we-work') }}">How we work</a>
            @endif
        </div>
    </section>
    @endif

    @if ($offers)
        @include('storefront.partials.offer-lanes', ['carousel' => true])
    @endif
    @if ($clips)
        <section class="scene exhibition" aria-labelledby="samples-heading">
            <div class="container-page">
                <h2 class="chapter-title" id="samples-heading">{{ $studioCopy['demos_title'] }}</h2>
                @include('storefront.demos.tiles', ['clips' => array_slice($clips, 0, 3)])
                <a class="text-link" href="{{ route('storefront.demos') }}">All sample work</a>
            </div>
        </section>
    @endif

    @if ($studio && count($studio->why_items ?? []))
        <section class="scene reasons" data-palette="paper" aria-labelledby="why-heading">
            <div class="container-page">
                <header class="reasons-head">
                    <p class="eyebrow">Reasons</p>
                    <h2 id="why-heading" class="chapter-title">{{ $studioCopy['why_title'] }}</h2>
                </header>
                <ol class="reason-list">
                    @foreach (array_slice($studio->why_items, 0, 4) as $item)
                        <li>
                            <span class="reason-node" data-anchor aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <h3>{{ $item['title'] }}</h3>
                            <p>{{ $item['body'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($bookingQuestions->isNotEmpty())
        <section class="scene service-faq" aria-labelledby="buyer-faq">
            <div class="container-page">
                @include('storefront.partials.buyer-faq')
                <a class="text-link" href="{{ route('storefront.faq') }}">All questions</a>
            </div>
        </section>
    @endif

    @include('storefront.partials.studio-fan')

    <section class="scene close" data-palette="ink" aria-labelledby="close-heading">
        <div class="container-page close-grid">
            <p class="eyebrow">Invitation</p>
            <h2 id="close-heading" class="close-title">{{ $studio->cta_title }}</h2>
            <div class="close-brief">
                @if (filled($studio->cta_body))<p>{{ $studio->cta_body }}</p>@endif
                <a href="{{ route('storefront.inquiry') }}" class="transmit transmit-light"><span>{{ $studio->cta_label }}</span><i aria-hidden="true"></i></a>
            </div>
        </div>
        <x-storefront.thread-study form="signal" class="close-study" />
    </section>
@endsection
