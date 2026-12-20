@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'services')

@section('content')
    @php
        $serviceCount = $categories->sum(fn ($category) => $category->services->count());
        $hasProcessPage = in_array('how-we-work', $publishedPages, true);
    @endphp
    <section class="scene track-opener" data-palette="ink" aria-labelledby="track-title">
        <div class="container-page track-layout">
            <h1 id="track-title"><em>{{ Str::before($studioCopy['services_heading'], ' ') }}</em>{{ str_contains($studioCopy['services_heading'], ' ') ? ' '.Str::after($studioCopy['services_heading'], ' ') : '' }}</h1>
            <div class="track-art"><x-storefront.thread-study form="knot" cycle /></div>
            <div class="track-intro">
                <h2>{{ $studioCopy['services_title'] }}</h2>
                @if ($serviceCount && filled($studioCopy['services_lead']))
                    <p>{{ str_replace(':service_count', ucfirst(\Illuminate\Support\Number::spell($serviceCount)), $studioCopy['services_lead']) }}</p>
                @endif
                <div class="catalog-actions">
                    <a href="#capabilities" class="catalog-button">Explore services <span aria-hidden="true">↓</span></a>
                    <a href="{{ route('storefront.inquiry') }}" class="catalog-link">{{ $studioCopy['services_cta'] }} ↗</a>
                </div>
                <div class="track-intro-cards" aria-label="Choose what to explore">
                    <a class="track-intro-feature" href="#capabilities">
                        <span class="mono">{{ $studioCopy['services_directory_title'] }}</span>
                        <strong>{{ $serviceCount }}</strong>
                        <span>Browse services <i aria-hidden="true">↘</i></span>
                    </a>
                    @if ($hasPublishedOffers)<a class="track-intro-tile" href="{{ route('storefront.offers.index') }}"><span>Compare</span> Launch offers <i aria-hidden="true">↗</i></a>@endif
                    @if ($hasProcessPage)
                        <a class="track-intro-tile" href="{{ url('/how-we-work') }}"><span>Delivery</span> How we work <i aria-hidden="true">↗</i></a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="scene track-message" data-palette="ink" aria-label="About {{ $store->brand_name }} services">
            <x-storefront.signature :text="$studioCopy['brand_line'] ?? $store->brand_name" :caption="false" />
            <p data-chapter-arrival>{{ $studioCopy['services_seo_description'] }}</p>
        </section>
        <section class="scene track-stats" aria-label="Studio capabilities" data-palette="ink">
            @if (filled($studioCopy['services_directory_image']))
                <img src="{{ url($studioCopy['services_directory_image']) }}" alt="{{ $store->brand_name }} services" loading="lazy" decoding="async" width="750" height="314">
            @endif
            <dl class="container-page">
                <div>
                    <dt>{{ Str::plural('Service', $serviceCount) }}</dt>
                    <dd>{{ sprintf('%02d', $serviceCount) }}</dd>
                </div>
                <div>
                    <dt>{{ Str::plural('Specialism', $categories->count()) }}</dt>
                    <dd>{{ sprintf('%02d', $categories->count()) }}</dd>
                </div>
            </dl>
        </section>
    @endif

    <section class="catalog-directory track-directory" data-palette="ink" id="capabilities" aria-labelledby="directory-heading">
        <div class="container-page">
            <h2 class="works-title" id="directory-heading">{{ $studioCopy['services_directory_title'] }}<span class="accent-stop">.</span></h2>
            @if ($categories->isNotEmpty())
                <nav class="directory-jumps" aria-label="Service categories">
                    @foreach ($categories as $category)
                        <a href="#cat-{{ $category->slug }}">
                            <x-storefront.service-symbol :category="$category->slug" />
                            {{ $category->name }} <span aria-hidden="true">↓</span>
                        </a>
                    @endforeach
                </nav>
            @endif
            <div class="capability-directory">
                @forelse ($categories as $category)
                    <section class="capability-group" id="cat-{{ $category->slug }}" aria-labelledby="cat-{{ $category->slug }}-heading">
                        <header class="capability-head">
                            <span class="mono" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }} / {{ sprintf('%02d', $loop->count) }}</span>
                            <x-storefront.specialism-art :category="$category->slug" />
                            <h3 id="cat-{{ $category->slug }}-heading">{{ $category->name }}</h3>
                        </header>
                        <ul class="capability-list">
                            @foreach ($category->services as $service)
                                <li data-chapter-arrival>
                                    <h4>
                                        <a href="{{ $service->url() }}">{{ $service->name }} <span aria-hidden="true">↗</span></a>
                                    </h4>
                                    <p>{{ $service->summary }}</p>
                                    <div class="capability-terms">
                                        <p>
                                            <x-storefront.icon name="tag" />
                                            {{ ($service->is_price_public ? ($service->price_note ?: $service->pricing_note) : null) ?: $studioCopy['services_quote_label'] }}
                                        </p>
                                        <a class="capability-inquiry" href="{{ route('storefront.inquiry', ['service' => $service->slug]) }}">
                                            Start a project<span class="sr-only"> for {{ $service->name }}</span> <span aria-hidden="true">↗</span>
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @empty
                    <x-storefront.empty-state icon="layers" :title="$studioCopy['services_empty_title']">
                        <a href="{{ route('storefront.inquiry') }}" class="transmit"><span>{{ $studioCopy['services_cta'] }}</span><i aria-hidden="true"></i></a>
                    </x-storefront.empty-state>
                @endforelse
            </div>
        </div>
    </section>

    @if ($hasProcessPage)
        <section class="scene track-next" data-palette="ink" aria-labelledby="track-next-heading">
            <div class="container-page">
                <div class="track-next-art"><x-storefront.thread-study form="signal" /></div>
                <div class="track-next-bar">
                    <h2 id="track-next-heading"><span>Delivery</span><em>How we work</em></h2>
                    <p>{{ $studioCopy['method_title'] }}</p>
                    <a class="catalog-button" href="{{ url('/how-we-work') }}">Process map <span aria-hidden="true">↗</span></a>
                </div>
            </div>
        </section>
    @endif

    @include('storefront.partials.studio-fan')

    <section class="scene close" data-palette="ink" aria-labelledby="services-close">
        <div class="container-page close-grid">
            <h2 id="services-close" class="close-title">{{ $studioCopy['services_cta'] }}</h2>
            <div class="close-brief">
                <p>{{ $studioCopy['services_cta_body'] }}</p>
                <a href="{{ route('storefront.inquiry') }}" class="transmit transmit-light"><span>{{ $studioCopy['services_cta'] }}</span><i aria-hidden="true"></i></a>
            </div>
        </div>
        <x-storefront.thread-study form="signal" class="close-study" />
    </section>
@endsection
