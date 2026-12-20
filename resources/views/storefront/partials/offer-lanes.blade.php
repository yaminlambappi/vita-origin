@php
    $carousel = ($carousel ?? false) && count($offers) > 1;
    $offerCategories = collect($offers)->pluck('demo_category')->unique()->values();
    $featuredSlug = $studioCopy['offers_featured_slug'];
    $initialOfferSlug = array_key_exists($featuredSlug, $offers) ? $featuredSlug : array_key_first($offers);
@endphp
<section id="offers" class="scene works offer-gallery" data-palette="ink" aria-labelledby="offers-heading">
    <div class="reference-collection-inner">
        <header class="works-head">
            <h2 id="offers-heading" class="works-title">{{ $studioCopy['offers_home_title'] }}<span class="accent-stop">.</span></h2>
            <p class="works-note">{{ $studioCopy['offers_lead'] }}</p>
            @if (($foundingSpots ?? 0) > 0)
                <p class="offer-availability">{{ $foundingSpots }} founding {{ \Illuminate\Support\Str::plural('spot', $foundingSpots) }} left</p>
            @endif
            <a class="text-link" href="{{ route('storefront.offers.index') }}">Compare all offers <span aria-hidden="true">↗</span></a>
        </header>
        @if ($carousel)
            <div class="offer-carousel" data-offer-carousel data-gallery aria-labelledby="offers-heading" role="region" aria-roledescription="carousel">
                <div class="service-slider-tabs offer-carousel-tabs" role="group" aria-label="Filter offers by category">
                    <button class="service-slider-tab is-active" type="button" data-gallery-filter data-offer-filter="all" aria-pressed="true">All offers</button>
                    @foreach ($offerCategories as $category)
                        <button class="service-slider-tab" type="button" data-gallery-filter data-offer-filter="{{ $category }}" aria-pressed="false">{{ $category }}</button>
                    @endforeach
                </div>
        @endif
        <div class="{{ $carousel ? 'offer-carousel-track' : 'offer-grid' }}" @if ($carousel) data-offer-track data-gallery-track @endif>
            @forelse ($offers as $pageSlug => $offer)
                <article class="offer-object{{ $carousel ? ' offer-slide' : '' }}{{ $carousel && $pageSlug === $initialOfferSlug ? ' is-active' : '' }}" @if ($carousel) data-offer-slide data-gallery-slide data-category="{{ $offer['demo_category'] }}" @endif>
                    <div class="offer-frame" data-format="{{ $offer['demo_category'] }}" data-orientation="{{ $offer['orientation'] }}" @if (!$offer['media_path']) data-moving-art @endif>@include('storefront.offers.media')</div>
                    <div class="offer-caption">
                        <div class="offer-copy">
                            <p class="eyebrow offer-category"><span class="offer-category-dots" aria-hidden="true"><i></i><i></i></span>{{ $offer['demo_category'] }}</p>
                            <h3><a href="{{ route('storefront.offers.show', $pageSlug) }}">{{ $offer['title'] }}</a></h3>
                            <p>{{ $offer['summary'] }}</p>
                            @if ($pageSlug === 'founding-client' && $foundingSpots > 0)
                                <p class="mono">{{ $foundingSpots }} founding {{ \Illuminate\Support\Str::plural('spot', $foundingSpots) }} left</p>
                            @endif
                        </div>
                        <div class="offer-packages">
                            @foreach ($offer['tiers'] as $key => $tier)
                                <div class="offer-ticket">
                                    <span class="offer-ticket-symbol" aria-hidden="true">
                                        <x-storefront.service-symbol :category="match ($offer['demo_category']) {
                                            'Chatbot', 'Promo video', 'Bundle', 'Call', 'Founding' => 'ai-agents',
                                            'Web', 'Media' => 'media',
                                            'Rescue' => 'rescue',
                                            default => 'software',
                                        }" />
                                    </span>
                                    <span class="offer-ticket-divider" aria-hidden="true"></span>
                                    <div class="offer-ticket-copy">
                                        <strong>{{ \App\Support\OfferCatalog::name($tier) }}</strong>
                                        <span>{{ \App\Support\OfferCatalog::price($tier) }} – {{ $tier['delivery'] }}</span>
                                    </div>
                                    <a class="offer-ticket-booking" href="{{ route('storefront.inquiry', ['offer' => $key]) }}" aria-label="Book this: {{ \App\Support\OfferCatalog::name($tier) }}">Book this</a>
                                </div>
                            @endforeach
                        </div>
                        <a class="text-link offer-explore" href="{{ route('storefront.offers.show', $pageSlug) }}">Explore offer <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            @empty
                <a class="transmit" href="{{ route('storefront.inquiry') }}">Discuss a custom project</a>
            @endforelse
        </div>
        @if ($carousel)
                <x-storefront.specimen-frames />
                <div class="offer-card-rail" role="group" aria-label="Choose an offer to preview" data-gallery-picks hidden>
                    @foreach ($offers as $offer)
                        <button type="button" class="offer-card-pick reference-specimen" data-gallery-pick="{{ $loop->index }}" aria-pressed="false">
                            <x-storefront.specimen-media :offer="$offer" />
                            <span class="specimen-caption"><span>{{ $offer['title'] }}</span> <small>{{ $offer['demo_category'] }}</small></span>
                        </button>
                    @endforeach
                </div>
                @include('storefront.partials.gallery-controls', ['item' => 'offer'])
            </div>
        @endif
    </div>
</section>
