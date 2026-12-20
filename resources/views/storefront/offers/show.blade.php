@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'service')

@section('content')
    @php
        $firstKey = array_key_first($packages);
        $first = $packages[$firstKey];
        $multiple = count($packages) > 1;
        $booking = route('storefront.inquiry', ['offer' => $firstKey]);
        $paymentTerms = \App\Support\OfferCatalog::paymentTerms($packages, $studioCopy['payment_terms']);
    @endphp
    <article class="offer-detail" data-track-view="view_item" data-track-type="offer" data-track-id="{{ $slug }}" data-track-label="{{ $offer['title'] }}">
        <x-storefront.catalog-hero class="offer-detail-hero" :eyebrow="$offer['demo_category'].' / Studio offer'" :title="$offer['title']">
            <p>{{ $offer['summary'] }}</p>
            <p class="catalog-price"><strong>@if ($multiple)From @endif{{ \App\Support\OfferCatalog::price($first) }}</strong> · {{ $first['delivery'] }}</p>
            <x-slot:actions>
                <a href="{{ $booking }}" class="catalog-button">Book this ↗</a>
                <a href="#pricing" class="catalog-link">{{ $multiple ? 'Compare tiers' : 'Pricing details' }} ↓</a>
            </x-slot:actions>
            <x-slot:media><figure class="offer-frame" data-orientation="{{ $offer['orientation'] }}">@include('storefront.offers.media')</figure></x-slot:media>
        </x-storefront.catalog-hero>

        <x-storefront.catalog-gallery :items="array_slice($offer['media_items'], 1)" />

        @if ($clips)
            <section class="scene service-body" aria-labelledby="offer-preview">
                <div class="container-page">
                    <h2 class="chapter-title" id="offer-preview">Sample work</h2>
                    @include('storefront.demos.tiles')
                </div>
            </section>
        @endif
        @if ($slug === 'founding-client')
            @php
                $spots = (int) \App\Models\StudioSetting::query()->value('founding_spots_remaining');
            @endphp
            @if ($spots > 0)
                <section class="scene service-body" aria-labelledby="founding-count">
                    <div class="container-page">
                        <h2 id="founding-count" class="chapter-title">{{ $spots }} founding {{ \Illuminate\Support\Str::plural('spot', $spots) }} left</h2>
                        <p>{{ $studioCopy['founding_case_study'] }}</p>
                    </div>
                </section>
            @endif
        @endif

        <section class="scene service-body offer-pricing" id="pricing" aria-labelledby="pricing-title">
            <div class="container-page">
                <header class="offer-heading">
                    <h2 class="chapter-title" id="pricing-title">Pricing <em>in USD</em></h2>
                    <a href="#offer-terms" class="text-link">Scope &amp; terms ↓</a>
                </header>
                <div @class(['offer-split', 'offer-comparison-grid' => $multiple])>
                    <div class="offer-packages">
                        @foreach ($packages as $key => $package)
                            @php
                                $name = \App\Support\OfferCatalog::name($package);
                                $recurring = isset($package['monthly']) && blank($package['price_label'] ?? null);
                            @endphp
                            <div class="package-ticket" data-chapter-arrival>
                                <svg class="ticket-lines" viewBox="0 0 300 170" fill="none" stroke="currentColor" aria-hidden="true">
                                    @for ($i = 0; $i < 29; $i++)
                                        <path d="M0 {{ 40 + $i * 4 }} C105 {{ 155 + $i * 3 }} 166 {{ -75 + $i * 6 }} 305 {{ 22 + $i * 5 }}"/>
                                    @endfor
                                </svg>
                                <h3>{{ $name }}</h3>
                                <p class="package-cost">
                                    @if ($recurring)
                                        <strong>${{ number_format($package['price']) }}</strong> setup
                                        <span>+ ${{ number_format($package['monthly']) }}/month</span>
                                    @else
                                        <strong>{{ \App\Support\OfferCatalog::price($package) }}</strong>
                                    @endif
                                </p>
                                @if ($multiple)<p class="package-description">{{ $package['summary'] }}</p>@endif
                                <div class="package-action">
                                    <p>
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/>
                                        </svg>
                                        {{ $package['delivery'] }}
                                    </p>
                                    <a class="catalog-button" href="{{ route('storefront.inquiry', ['offer' => $key]) }}">Book this<span class="sr-only"> {{ $name }}</span> <span aria-hidden="true">↗</span></a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="offer-includes">
                        <h3 id="deliverables">What’s included</h3>
                        <ul>
                            @foreach ($offer['features'] as $feature)
                                <li>
                                    <svg width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.7" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10" stroke-opacity=".45"/><path d="m7 12 3.5 3.5L17 9"/>
                                    </svg>
                                    {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                        @foreach ($packages as $package)
                            @if (isset($package['monthly']) && filled($package['monthly_details'] ?? null))
                                <div class="offer-monthly">
                                    <h4>{{ $multiple ? \App\Support\OfferCatalog::name($package).' · ' : '' }}Monthly coverage</h4>
                                    <p>{{ $package['monthly_details'] }}</p>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        @if (!empty($offer['chat_examples']))
            @include('storefront.offers.chat-preview')
        @endif

        <section class="scene service-body offer-plan" aria-labelledby="offer-process">
            <div class="container-page">
                <h2 class="chapter-title" id="offer-process">How it <em>works</em></h2>
                <ol class="offer-timeline">
                    @foreach ($offer['steps'] as $step)
                        <li data-chapter-arrival>
                            <span class="mono">Stage {{ sprintf('%02d', $loop->iteration) }}</span>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ $step['body'] }}</p>
                            @if (! empty($step['timeframe']))<p class="stage-time">{{ $step['timeframe'] }}</p>@endif
                        </li>
                    @endforeach
                </ol>
                @unless ($clips)
                    <div class="offer-sample">
                        <p>{{ in_array($offer['demo_category'], ['Promo video', 'Media'], true) ? 'Free 10-second sample on request' : 'Free 10-second workflow walkthrough on request' }}</p>
                        <a class="text-link" href="{{ route('storefront.inquiry', ['offer' => $firstKey, 'sample' => 1]) }}">Request a sample ↗</a>
                    </div>
                @endunless
            </div>
        </section>

        <section class="scene service-body" id="offer-terms" aria-labelledby="terms-heading">
            <div class="container-page offer-split">
                <div>
                    <h2 class="chapter-title" id="terms-heading">Scope <em>&amp; terms</em></h2>
                    <h3 class="eyebrow">Who it’s for</h3>
                    <p>{{ $offer['audience'] }}</p>
                </div>
                <div class="service-questions">
                    @if ($slug === 'discovery-call')
                        <p class="mb-4">The call is free. These terms apply if you decide to start a paid project.</p>
                    @endif
                    <details open>
                        <summary>Outside this offer<span class="disclosure-mark" aria-hidden="true"></span></summary>
                        <div class="disclosure-a">{{ $offer['exclusions'] }}</div>
                    </details>
                    @if (filled($studioCopy['revision_policy']) || filled($studioCopy['offer_delivery_note']))
                        <details>
                            <summary>Revisions &amp; delivery<span class="disclosure-mark" aria-hidden="true"></span></summary>
                            <div class="disclosure-a">
                                <p>{{ $studioCopy['revision_policy'] }}</p>
                                <p>{{ $studioCopy['offer_delivery_note'] }}</p>
                            </div>
                        </details>
                    @endif
                    @if ($paymentUrl || filled($paymentTerms) || filled($studioCopy['offer_payment_note']))
                        <details>
                            <summary>Payment details<span class="disclosure-mark" aria-hidden="true"></span></summary>
                            <div class="disclosure-a">
                                <p>{{ $paymentTerms }}</p>
                                @if ($paymentUrl)
                                    <a class="text-link" href="{{ $paymentUrl }}">View payment instructions</a>
                                @else
                                    <p>{{ $studioCopy['offer_payment_note'] }}</p>
                                @endif
                            </div>
                        </details>
                    @endif
                </div>
            </div>
        </section>

        @if ($offer['faqs'])
            <section class="scene service-faq" aria-labelledby="faq-heading">
                <div class="container-page offer-split">
                    <h2 id="faq-heading" class="chapter-title">Questions<em>?</em></h2>
                    <div class="disclosure-set service-questions">
                        @foreach ($offer['faqs'] as $faq)
                            <x-storefront.disclosure :question="$faq['q']"><p>{{ $faq['a'] }}</p></x-storefront.disclosure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="scene service-body offer-close" aria-labelledby="offer-next" data-palette="ink">
            <div class="container-page">
                <h2 class="chapter-title" id="offer-next">{{ $offer['campaign_cta_label'] ?: $first['name'] }}</h2>
                @if (filled($offer['outcome']))<p>{{ $offer['outcome'] }}</p>@endif
                <div class="catalog-actions">
                    @foreach ($packages as $key => $package)
                        <a class="catalog-button" href="{{ route('storefront.inquiry', ['offer' => $key]) }}">
                            {{ $multiple ? \App\Support\OfferCatalog::name($package) : 'Start an inquiry' }} <span aria-hidden="true">↗</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
        <div class="offer-booking">
            <span>{{ \App\Support\OfferCatalog::price($first) }}</span>
            <a href="{{ $multiple ? '#pricing' : $booking }}" class="transmit"><span>{{ $multiple ? 'Compare' : 'Book this' }}</span><i aria-hidden="true"></i></a>
        </div>
    </article>
@endsection
