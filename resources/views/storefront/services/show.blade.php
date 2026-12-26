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
        $localPreview = in_array($family, ['water', 'electrolyte', 'juice'], true);
        $concept = $localPreview && ! $service->mediaItems();
        $cta = $service->cta_label ?: $studioCopy['services_cta'];
        $variants = match ($family) {
            'water' => [
                ['code' => '330ml', 'label' => '330 ml Single', 'pack' => '330 ml bottle · Hospitality & table format'],
                ['code' => '500ml', 'label' => '500 ml On-the-Go', 'pack' => '500 ml bottle · Everyday retail & personal format'],
                ['code' => '1500ml', 'label' => '1.5 L Family', 'pack' => '1.5 L bottle · Home & family table format'],
            ],
            'electrolyte' => [
                ['code' => '330ml', 'label' => '330 ml Compact', 'pack' => '330 ml bottle · Quick isotonic replenishment'],
                ['code' => '500ml', 'label' => '500 ml Sport Cap', 'pack' => '500 ml ergonomic active sport bottle'],
                ['code' => '1000ml', 'label' => '1 L Endurance', 'pack' => '1 L training & outdoor recovery format'],
            ],
            'juice' => [
                ['code' => '250ml', 'label' => '250 ml Single', 'pack' => '250 ml bottle · Breakfast & café format'],
                ['code' => '500ml', 'label' => '500 ml Chilled Grab', 'pack' => '500 ml bottle · Everyday fruit refreshment'],
                ['code' => '1000ml', 'label' => '1 L Table Carafe', 'pack' => '1 L bottle · Family & dining table format'],
            ],
            default => [
                ['code' => '500ml', 'label' => '500 ml Standard', 'pack' => 'Standard 500 ml bottle format'],
            ],
        };
    @endphp
    <article data-track-view="view_item" data-track-type="service" data-track-id="{{ $service->slug }}" data-track-label="{{ $service->name }}">
        <section class="detail detail--editorial" data-family="{{ $family }}" data-product="{{ $service->slug }}" @if($concept) data-journey @endif>
            @php
                $detailWord = ['water' => 'PURE', 'electrolyte' => 'HYDRATE', 'juice' => 'FRESH'][$family] ?? 'ORIGIN';
            @endphp
            <span class="editorial-bg-word editorial-bg-word--detail" aria-hidden="true">{{ $detailWord }}</span>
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

                    @php
                        $baseRetail = (float) ($erpItem->retail_price > 0 ? $erpItem->retail_price : 20.00);
                        $cartonUnits = (int) $erpItem->units_per_carton > 1 ? (int) $erpItem->units_per_carton : 12;
                        $caseUnits = (int) $erpItem->units_per_case > 1 ? (int) $erpItem->units_per_case : 24;
                    @endphp

                    <div class="variant-picker detail-commerce-card" data-variant-picker data-base-url="{{ $booking }}" data-base-price="{{ $baseRetail }}" data-carton-units="{{ $cartonUnits }}" data-case-units="{{ $caseUnits }}">
                        <div class="detail-price-header">
                            <div>
                                <span class="detail-price-val mono" data-detail-price>BDT {{ number_format($baseRetail, 2) }}</span>
                                <span class="detail-price-unit" data-detail-price-unit> / single bottle</span>
                            </div>
                            <span class="product-stock-pill product-stock-pill--{{ $stockInfo['badge_tone'] }}" data-detail-stock>
                                {{ $stockInfo['badge_label'] }} · SKU: <span data-detail-sku>{{ $erpItem->sku }}</span>
                            </span>
                        </div>

                        <p class="variant-picker-label">01 · Select bottle size &amp; format</p>
                        <div class="variant-pills" role="radiogroup" aria-label="Select pack format">
                            @foreach($variants as $idx => $variant)
                                <button type="button" class="variant-pill" role="radio" aria-checked="{{ $idx === 0 ? 'true' : 'false' }}" data-variant-code="{{ $variant['code'] }}" data-variant-pack="{{ $variant['pack'] }}">{{ $variant['label'] }}</button>
                            @endforeach
                        </div>
                        <p class="variant-pack-note" data-variant-note>{{ $variants[0]['pack'] }}</p>

                        @if($stockInfo['is_purchasable'])
                            <form id="detail-purchase-form" method="POST" action="{{ route('storefront.cart.add') }}" data-detail-purchase-form class="detail-purchase-form">
                                @csrf
                                <input type="hidden" name="service_id" value="{{ $service->id }}">
                                <input type="hidden" name="item_id" value="{{ $erpItem->id }}">
                                <input type="hidden" name="variant_code" value="{{ $variants[0]['code'] }}" data-detail-variant-input>

                                <div class="detail-purchase-grid">
                                    <div>
                                        <label class="detail-field-label" for="detail_pack_unit">02 · Packaging Option</label>
                                        <select id="detail_pack_unit" name="pack_unit" data-detail-pack-select class="input detail-input">
                                            <option value="bottle">Single Bottle (1×)</option>
                                            <option value="carton">Carton ({{ $cartonUnits }}× bottles)</option>
                                            <option value="case">Case ({{ $caseUnits }}× bottles · 5% Case Discount)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="detail-field-label" for="detail_quantity">03 · Quantity</label>
                                        <div class="qty-stepper qty-stepper--detail">
                                            <button type="button" class="qty-stepper-btn" data-detail-qty-step="-1" aria-label="Decrease quantity">−</button>
                                            <input type="number" id="detail_quantity" name="quantity" value="1" min="1" max="500" data-detail-qty-input class="input detail-input">
                                            <button type="button" class="qty-stepper-btn" data-detail-qty-step="1" aria-label="Increase quantity">+</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="detail-purchase-actions">
                                    <button type="submit" class="pill detail-buy-primary" data-add-to-cart-btn>
                                        <span data-add-label>Add to Cart</span> <x-storefront.liquid-icon name="next"/>
                                    </button>
                                    <button type="submit" name="buy_now" value="1" class="pill pill-ghost detail-buy-secondary">
                                        Buy Now <x-storefront.liquid-icon name="out"/>
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="detail-unavailable-banner">
                                <strong>Currently Unavailable for Direct Checkout:</strong> {{ $stockInfo['badge_label'] }}.
                            </div>
                        @endif

                        <div class="detail-trust-strip">
                            <span><x-storefront.liquid-icon name="shield"/> QA Released Stock</span>
                            <span><x-storefront.liquid-icon name="truck"/> Fast Home &amp; Office Delivery</span>
                            @if(($activePartner ?? null) && in_array($activePartner->partner_type, ['dealer', 'distributor'], true))
                                <a href="{{ route('storefront.dealer.dashboard') }}" class="text-link" style="padding:0;font-size:12px">Wholesale Dealer Portal →</a>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($cover = $service->mediaItems()[0] ?? null)
                    <div class="detail-media-stage">
                        <div class="detail-media-halo" aria-hidden="true"></div>
                        <x-storefront.catalog-media :item="$cover" :label="$service->name" class="offer-media" width="960" height="640" />
                        <span class="product-ground-shadow product-ground-shadow--detail" aria-hidden="true"></span>
                    </div>
                @elseif ($concept)
                    <div class="bottle" aria-hidden="true">
                        <img style="view-transition-name:bottle-{{ $service->slug }}" src="{{ asset('liquid/'.$family.'.webp') }}" alt="">
                        <span class="product-ground-shadow product-ground-shadow--detail"></span>
                    </div>
                @endif
            </div>
        </section>

        <x-storefront.catalog-gallery :items="array_slice($service->mediaItems(), 1)" />

        <section class="scene service-body editorial-section" data-family="{{ $family }}" data-palette="paper" aria-label="Product details">
            <span class="editorial-bg-word" aria-hidden="true">CRAFT</span>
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

                    <div class="editorial-pack-matrix" aria-label="Packaging and volume formats">
                        <div class="editorial-pack-col">
                            <span class="mono">01 · SINGLE</span>
                            <strong>1 × Bottle</strong>
                            <span>Immediate chill &amp; on-the-go retail</span>
                        </div>
                        <div class="editorial-pack-col">
                            <span class="mono">02 · CARTON</span>
                            <strong>{{ $cartonUnits }} × Bottles</strong>
                            <span>Pantry, office &amp; café counter stock</span>
                        </div>
                        <div class="editorial-pack-col">
                            <span class="mono">03 · CASE</span>
                            <strong>{{ $caseUnits }} × Bottles</strong>
                            <span>Retail shelf &amp; 5% case advantage</span>
                        </div>
                        <div class="editorial-pack-col">
                            <span class="mono">04 · PALLET</span>
                            <strong>Wholesale</strong>
                            <span>FEFO lot-traced regional distribution</span>
                        </div>
                    </div>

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
            <section class="scene related-range editorial-section" aria-labelledby="related-products-heading">
                <span class="editorial-bg-word" aria-hidden="true">RANGE</span>
                <div class="container-page">
                    <header class="range-header">
                        <div>
                            <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Explore More Refreshment</p>
                            <h2 id="related-products-heading">Related <em>products.</em></h2>
                        </div>
                        <a class="pill pill-ghost" href="{{ route('storefront.products.index') }}">All products <x-storefront.liquid-icon name="next"/></a>
                    </header>
                    <div class="editorial-canvas">
                        <div class="gallery gallery--borderless">
                            @foreach($relatedProducts as $idx => $related)
                                <x-storefront.liquid-product-card :product="$related" :category="$related->category" :index="$idx" variant="compact" />
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if($stockInfo['is_purchasable'])
            <div class="sticky-buy-bar" data-sticky-buy-bar hidden aria-label="Quick purchase bar">
                <div class="container-page sticky-buy-inner">
                    <div class="sticky-buy-info">
                        <strong>{{ $service->name }}</strong>
                        <span class="mono" data-sticky-price>BDT {{ number_format($baseRetail, 2) }}</span>
                    </div>
                    <div class="sticky-buy-actions">
                        <a href="#detail-purchase-form" class="pill pill-sm pill-ghost">Options</a>
                        <button type="submit" form="detail-purchase-form" class="pill pill-sm">Add to Cart <x-storefront.liquid-icon name="next"/></button>
                    </div>
                </div>
            </div>
        @endif

        @include('storefront.partials.partner')
    </article>
@endsection
