@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'service')

@section('content')
    @php
        $booking = $service->cta_url
            ? url($service->cta_url)
            : route('storefront.inquiry', ['service' => $service->slug, 'from' => url()->current()]);
        $cta = $service->cta_label ?: $studioCopy['services_cta'];
    @endphp
    <article data-track-view="view_item" data-track-type="service" data-track-id="{{ $service->slug }}" data-track-label="{{ $service->name }}">
        <x-storefront.catalog-hero :eyebrow="$service->category?->name ?? $studioCopy['studio_eyebrow']" :title="$service->name" study="signal">
            {{ $service->tagline ?: $service->summary }}
            <x-slot:actions>
                <a class="catalog-button" href="{{ $booking }}">{{ $cta }} ↗</a>
                <a class="catalog-link" href="{{ route('storefront.products.index') }}">All products</a>
            </x-slot:actions>
            <x-slot:media>
                @if ($cover = $service->mediaItems()[0] ?? null)
                    <figure class="offer-frame">
                        <x-storefront.catalog-media :item="$cover" :label="$service->name" class="offer-media" width="960" height="640" />
                    </figure>
                @else
                    <figure class="offer-frame service-panel-art" aria-hidden="true">
                        <x-storefront.product-symbol :category="$service->icon ?: $service->category?->slug" style="width:min(70%,280px);height:auto;margin:auto;display:block" />
                    </figure>
                @endif
            </x-slot:media>
        </x-storefront.catalog-hero>

        <x-storefront.catalog-gallery :items="array_slice($service->mediaItems(), 1)" />

        <section class="scene service-body" data-palette="paper" aria-label="Product details">
            <div class="container-page service-anatomy">
                <div class="service-copy">
                    @if ($service->problem)
                        <h2 class="chapter-title">Overview</h2>
                        <p>{{ $service->problem }}</p>
                        @if ($service->stakes)<p>{{ $service->stakes }}</p>@endif
                        @if ($service->outcome)
                            <h2 class="chapter-title">What you get</h2>
                            <p>{{ $service->outcome }}</p>
                        @endif
                    @else
                        <div class="case-prose whitespace-pre-line">{{ $service->body ?: $service->summary }}</div>
                    @endif
                    @if ($service->deliverables ?: $service->features)
                        <ul class="cut-list">
                            @foreach ($service->deliverables ?: $service->features as $feature)
                                <li data-anchor>{{ $feature }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($service->who_its_for)
                        <h2 class="eyebrow">Who it’s for</h2>
                        <p>{{ $service->who_its_for }}</p>
                    @endif
                </div>
                <aside class="service-side" data-anchor>
                    <p class="eyebrow">Pricing</p>
                    <p class="service-price">{{ $service->price_note ?: $service->pricing_note ?: 'Pricing is confirmed in writing.' }}</p>
                    @if ($service->timeline)<p>{{ $service->timeline }}</p>@endif
                    <a href="{{ $booking }}" class="transmit"><span>{{ $cta }}</span><i aria-hidden="true"></i></a>
                </aside>
            </div>
        </section>

        @if ($service->process_steps)
            <section class="scene method" data-palette="ink" aria-labelledby="service-plan">
                <div class="container-page">
                    <h2 id="service-plan" class="chapter-title">{{ $studioCopy['method_title'] }}</h2>
                    <ol class="method-track">
                        @foreach ($service->process_steps as $step)
                            <li>
                                <span class="mono">Stage {{ sprintf('%02d', $loop->iteration) }}</span>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['body'] }}</p>
                                @if (! empty($step['timeframe']))<p class="mono">{{ $step['timeframe'] }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        @if ($service->slug === 'ai-chat-agent')
            @include('storefront.offers.chatbot')
        @endif

        @if ($foundingSpots > 0)
            <section class="scene service-body" aria-labelledby="founding-heading">
                <div class="container-page">
                    <h2 id="founding-heading" class="chapter-title">{{ $studioCopy['founding_title'] }}</h2>
                    <p>{{ $foundingSpots }} founding {{ \Illuminate\Support\Str::plural('spot', $foundingSpots) }} left. {{ $studioCopy['founding_case_study'] }} {{ $studioCopy['founding_proof_note'] }}</p>
                    <a class="text-link" href="{{ route('storefront.offers.show', 'founding-client') }}">See the founding client offer</a>
                </div>
            </section>
        @endif

        @if ($service->faqs)
            <section class="scene service-faq" data-palette="paper" aria-labelledby="faq-heading">
                <div class="container-page">
                    <h2 id="faq-heading" class="eyebrow">Questions</h2>
                    <div class="disclosure-set service-questions">
                        @foreach ($service->faqs as $faq)
                            <x-storefront.disclosure :question="$faq['q']">
                                <p>{{ $faq['a'] }}</p>
                            </x-storefront.disclosure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <div class="offer-booking">
            <span>{{ $service->price_note ?: $cta }}</span>
            <a href="{{ $booking }}" class="transmit"><span>{{ $cta }}</span><i aria-hidden="true"></i></a>
        </div>
    </article>
@endsection
