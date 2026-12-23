@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'service')

@section('content')
    @php
        $booking = $service->cta_url
            ? url($service->cta_url)
            : route('storefront.inquiry', ['product' => $service->slug, 'from' => url()->current()]);
        $contactUrl = route('storefront.contact', ['product' => $service->slug, 'from' => url()->current()]);
        $family = $service->category?->slug ?: $service->familySlug();
        $localPreview = app()->environment('local', 'testing') && in_array($family, ['water', 'electrolyte', 'juice'], true);
        $concept = $localPreview && ! $service->mediaItems();
        $cta = $service->cta_label ?: $studioCopy['services_cta'];
        $variants = match ($family) {
            'water' => [
                ['code' => '330ml', 'label' => '330 ml Single', 'pack' => '24 × 330 ml case · Hospitality & table format'],
                ['code' => '500ml', 'label' => '500 ml On-the-Go', 'pack' => '24 × 500 ml shrink case · Everyday retail format'],
                ['code' => '1500ml', 'label' => '1.5 L Family', 'pack' => '12 × 1.5 L case · Supermarket & home pantry format'],
                ['code' => 'pallet', 'label' => 'Wholesale Pallet', 'pack' => 'Full pallet configuration · Regional distribution'],
            ],
            'electrolyte' => [
                ['code' => '500ml-sport', 'label' => '500 ml Sport Cap', 'pack' => '24 × 500 ml case · Ergonomic active bottle'],
                ['code' => '12pack', 'label' => '12-Pack Retail Tray', 'pack' => '12 × 500 ml shelf-ready tray · Convenience & gym coolers'],
                ['code' => 'pallet', 'label' => 'Wholesale Pallet', 'pack' => 'Full or mixed electrolyte pallet · Distributor supply'],
            ],
            'juice' => [
                ['code' => '250ml', 'label' => '250 ml Single', 'pack' => '24 × 250 ml case · Breakfast & café counter format'],
                ['code' => '500ml', 'label' => '500 ml Chilled Grab', 'pack' => '12 × 500 ml case · Retail cooler format'],
                ['code' => '1000ml', 'label' => '1 L Table Carafe', 'pack' => '12 × 1 L case · Family & hospitality service'],
                ['code' => 'pallet', 'label' => 'Wholesale Pallet', 'pack' => 'FEFO-managed pallet · Foodservice & retail distribution'],
            ],
            default => [
                ['code' => 'case', 'label' => 'Retail Case', 'pack' => 'Standard case configuration'],
                ['code' => 'pallet', 'label' => 'Wholesale Pallet', 'pack' => 'Bulk distributor configuration'],
            ],
        };
    @endphp
    <article data-track-view="view_item" data-track-type="service" data-track-id="{{ $service->slug }}" data-track-label="{{ $service->name }}">
        <section class="detail" data-family="{{ $family }}" data-product="{{ $service->slug }}" @if($concept) data-journey @endif>
            @if($concept)
                <div class="swell"></div>
                <div class="camera" aria-hidden="true"><canvas hidden></canvas></div>
            @else
                <div class="swell" aria-hidden="true"></div>
            @endif
            <div class="container-page detail-grid">
                <div class="detail-copy">
                    <div class="detail-breadcrumbs">
                        <a class="eyebrow" href="{{ route('storefront.products.index') }}"><x-storefront.liquid-icon name="prev"/> All products</a>
                        @if($service->category)
                            <span class="detail-crumb-sep" aria-hidden="true">/</span>
                            <a class="eyebrow" href="{{ route('storefront.products.index', ['family' => $family]) }}"><x-storefront.liquid-icon :name="$family"/> {{ $service->category->name }}</a>
                        @endif
                    </div>

                    <h1>{{ $service->name }}</h1>
                    <p class="lead">{{ $service->tagline ?: $service->summary }}</p>

                    <div class="variant-picker" data-variant-picker data-base-url="{{ $booking }}">
                        <p class="variant-picker-label">Available pack formats</p>
                        <div class="variant-pills" role="radiogroup" aria-label="Select pack format">
                            @foreach($variants as $idx => $variant)
                                <button type="button" class="variant-pill" role="radio" aria-checked="{{ $idx === 0 ? 'true' : 'false' }}" data-variant-code="{{ $variant['code'] }}" data-variant-pack="{{ $variant['pack'] }}">{{ $variant['label'] }}</button>
                            @endforeach
                        </div>
                        <p class="variant-pack-note" data-variant-note>{{ $variants[0]['pack'] }}</p>
                    </div>

                    <div class="hero-actions">
                        <a class="pill" href="{{ $booking }}" data-variant-cta>{{ $cta }} <x-storefront.liquid-icon name="out"/></a>
                        <a class="pill pill-ghost" href="{{ $contactUrl }}">Product question <x-storefront.liquid-icon name="next"/></a>
                    </div>
                </div>

                @if ($cover = $service->mediaItems()[0] ?? null)
                    <div class="detail-media-stage">
                        <div class="detail-media-halo" aria-hidden="true"></div>
                        <x-storefront.catalog-media :item="$cover" :label="$service->name" class="offer-media" width="960" height="640" />
                    </div>
                @elseif ($concept)
                    <div class="bottle" aria-hidden="true"><img src="{{ asset('liquid/'.$family.'.webp') }}" alt=""></div>
                @endif
            </div>
        </section>

        <x-storefront.catalog-gallery :items="array_slice($service->mediaItems(), 1)" />

        <section class="scene service-body" data-family="{{ $family }}" data-palette="paper" aria-label="Product details">
            <div class="container-page service-anatomy">
                <div class="service-copy">
                    <p class="eyebrow"><x-storefront.liquid-icon :name="$family"/> Verified Specifications &amp; Profile</p>
                    @if ($service->problem)
                        <h2 class="chapter-title">Product overview</h2>
                        <p class="lead">{{ $service->summary }}</p>
                        <p>{{ $service->problem }}</p>
                        @if ($service->stakes)<p>{{ $service->stakes }}</p>@endif
                        @if ($service->outcome)
                            <h2 class="chapter-title">Commercial &amp; shelf delivery</h2>
                            <p>{{ $service->outcome }}</p>
                        @endif
                    @else
                        <h2 class="chapter-title">Product overview</h2>
                        <div class="case-prose whitespace-pre-line">{{ $service->body ?: $service->summary }}</div>
                    @endif

                    @if ($service->deliverables ?: $service->features)
                        <div class="spec-block">
                            <h3 class="eyebrow"><x-storefront.liquid-icon name="check"/> Pack &amp; quality specifications</h3>
                            <ul class="cut-list">
                                @foreach ($service->deliverables ?: $service->features as $feature)
                                    <li data-anchor><x-storefront.liquid-icon name="check"/> <span>{{ $feature }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($service->who_its_for)
                        <div class="spec-block">
                            <h2 class="eyebrow"><x-storefront.liquid-icon name="globe"/> Distribution &amp; channel fit</h2>
                            <p>{{ $service->who_its_for }}</p>
                        </div>
                    @endif
                </div>

                <aside class="service-side" data-anchor>
                    <p class="eyebrow"><x-storefront.liquid-icon name="truck"/> Commercial Supply</p>
                    <h3 class="side-heading">Wholesale &amp; distribution</h3>
                    <p class="service-price">{{ $service->price_note ?: $service->pricing_note ?: 'Pricing is confirmed in writing.' }}</p>
                    @if ($service->timeline)
                        <p class="side-meta"><strong>Dispatch &amp; lead time:</strong> {{ $service->timeline }}</p>
                    @endif
                    <ul class="side-guarantees">
                        <li><x-storefront.liquid-icon name="shield"/> Quarantine hold until authorized QA release</li>
                        <li><x-storefront.liquid-icon name="flask"/> Full batch &amp; lot genealogy on every case</li>
                        <li><x-storefront.liquid-icon name="truck"/> Case &amp; pallet options for regional partners</li>
                    </ul>
                    <a href="{{ $booking }}" class="transmit" data-variant-cta><span>{{ $cta }}</span><x-storefront.liquid-icon name="out"/></a>
                </aside>
            </div>
        </section>

        @if ($service->process_steps)
            <section class="scene method" data-family="{{ $family }}" data-palette="ink" aria-labelledby="service-plan">
                <div class="container-page">
                    <p class="eyebrow"><x-storefront.liquid-icon name="flask"/> Production &amp; Quality Flow</p>
                    <h2 id="service-plan" class="chapter-title">From treatment to <em>release.</em></h2>
                    <ol class="method-track">
                        @foreach ($service->process_steps as $step)
                            <li class="method-step-card">
                                <span class="mono">{{ $step['timeframe'] ?: 'Stage ' . sprintf('%02d', $loop->iteration) }}</span>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['body'] }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        @if ($service->faqs)
            <section class="scene service-faq" data-palette="paper" aria-labelledby="faq-heading">
                <div class="container-page">
                    <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Product Questions</p>
                    <h2 id="faq-heading" class="chapter-title">Frequently asked <em>questions.</em></h2>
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

        @if(isset($relatedProducts) && $relatedProducts->isNotEmpty())
            <section class="scene related-range" aria-labelledby="related-products-heading">
                <div class="container-page">
                    <header class="range-header">
                        <div>
                            <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Explore More Refreshment</p>
                            <h2 id="related-products-heading">Related <em>products.</em></h2>
                        </div>
                        <a class="pill pill-ghost" href="{{ route('storefront.products.index') }}">All products <x-storefront.liquid-icon name="next"/></a>
                    </header>
                    <div class="gallery">
                        @foreach($relatedProducts as $idx => $related)
                            <x-storefront.liquid-product-card :product="$related" :category="$related->category" :index="$idx" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        @include('storefront.partials.partner')
    </article>
@endsection
