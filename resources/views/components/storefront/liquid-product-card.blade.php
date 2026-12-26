@props(['product', 'category' => null, 'index' => 0, 'variant' => 'default'])
@php
    $cat = $category ?? ($product->relationLoaded('category') ? $product->category : null);
    if ($cat && ! $product->relationLoaded('category')) {
        $product->setRelation('category', $cat);
    }
    $family = $cat?->slug ?: $product->familySlug();
    $familyName = $cat?->name ?: 'Beverage';
    $cover = $product->mediaItems()[0] ?? null;
    $pricingSvc = app(\App\Domain\Sales\PricingResolutionService::class);
    $erpItem = $pricingSvc->resolveItemForService($product);
    $stockInfo = $pricingSvc->availableStockForItem($erpItem);
    $retailPrice = (float) ($erpItem->retail_price > 0 ? $erpItem->retail_price : 20.00);
    $cartonUnits = (int) $erpItem->units_per_carton > 1 ? (int) $erpItem->units_per_carton : 12;
    $caseUnits = (int) $erpItem->units_per_case > 1 ? (int) $erpItem->units_per_case : 24;
    $volumeMl = (int) ($erpItem->volume_ml ?: 500);
@endphp
<article class="product product--borderless product--{{ $variant }}" data-family="{{ $family }}" data-product="{{ $product->slug }}" data-product-card data-tilt-card data-base-price="{{ $retailPrice }}" data-carton-units="{{ $cartonUnits }}" data-case-units="{{ $caseUnits }}" style="--card-index:{{ $index }}">
    <a href="{{ $product->url() }}" class="waterline" data-product-transition-link aria-label="View {{ $product->name }} details">
        <div class="waterline-orb" aria-hidden="true"></div>
        <span class="waterline-pedestal-ring" aria-hidden="true"></span>
        @if($cover)
            <x-storefront.catalog-media :item="$cover" :label="$product->name" :controls="false" class="pack"/>
        @elseif(in_array($family, ['water','electrolyte','juice'], true))
            <img loading="lazy" class="pack" style="view-transition-name:bottle-{{ $product->slug }}" src="{{ asset('liquid/'.$family.'.webp') }}" alt="{{ $product->name }} bottle">
        @else
            <div class="waterline-monogram" aria-hidden="true">
                <x-storefront.liquid-icon :name="$family" />
            </div>
        @endif
        <span class="product-ground-shadow" aria-hidden="true"></span>
    </a>

    <div class="product-body">
        <div class="product-top-bar">
            <small class="waterline-tag"><x-storefront.liquid-icon :name="$family"/> {{ $familyName }}</small>
            <span class="product-stock-pill product-stock-pill--{{ $stockInfo['badge_tone'] }}" data-stock-badge title="{{ $stockInfo['badge_label'] }}">
                <span class="product-stock-dot" aria-hidden="true"></span>
                {{ $stockInfo['is_purchasable'] ? 'In Stock' : 'Unavailable' }}
            </span>
        </div>

        <div class="product-head-block">
            <h3 class="product-title"><a href="{{ $product->url() }}" data-product-transition-link>{{ $product->name }}</a></h3>
            @if(!empty($product->summary))
                <p class="product-excerpt">{{ \Illuminate\Support\Str::limit($product->summary, 68) }}</p>
            @endif
        </div>

        <div class="product-price-row">
            <div class="product-price-figure">
                <span class="product-price-val mono" data-card-price>BDT {{ number_format($retailPrice, 2) }}</span>
                <span class="product-price-unit" data-card-unit>/ bottle</span>
            </div>
            <div class="product-price-meta">
                <span class="product-meta-line">{{ $volumeMl }} ML</span>
                <span class="product-meta-sep" aria-hidden="true">·</span>
                <span class="product-pack-caption" data-card-pack-caption>Single Bottle</span>
            </div>
        </div>

        @if($stockInfo['is_purchasable'])
            <form method="POST" action="{{ route('storefront.cart.add') }}" class="product-shop-form" data-card-shop-form>
                @csrf
                <input type="hidden" name="service_id" value="{{ $product->id }}">
                <input type="hidden" name="item_id" value="{{ $erpItem->id }}">

                <div class="product-pack-pills" role="group" aria-label="Select pack format for {{ $product->name }}">
                    <button type="button" class="product-pack-pill is-active" data-card-pack-pill="bottle" aria-pressed="true">
                        <span class="product-pack-name">Single</span>
                        <small class="product-pack-mult">1×</small>
                    </button>
                    <button type="button" class="product-pack-pill" data-card-pack-pill="carton" aria-pressed="false">
                        <span class="product-pack-name">Carton</span>
                        <small class="product-pack-mult">{{ $cartonUnits }}×</small>
                    </button>
                    <button type="button" class="product-pack-pill" data-card-pack-pill="case" aria-pressed="false">
                        <span class="product-pack-name">Case</span>
                        <small class="product-pack-mult">{{ $caseUnits }}×</small>
                    </button>
                </div>

                <div class="product-shop-controls">
                    <select name="pack_unit" data-card-pack-select aria-label="Packaging format for {{ $product->name }}" class="product-select sr-only" tabindex="-1">
                        <option value="bottle" selected>Single (1×)</option>
                        <option value="carton">Carton ({{ $cartonUnits }}×)</option>
                        <option value="case">Case ({{ $caseUnits }}×)</option>
                    </select>

                    <div class="product-qty-stepper" aria-label="Quantity selector">
                        <button type="button" class="product-qty-btn" data-card-qty-step="-1" aria-label="Decrease quantity">−</button>
                        <input type="number" name="quantity" value="1" min="1" max="500" data-card-qty-input aria-label="Quantity for {{ $product->name }}" class="product-qty-input">
                        <button type="button" class="product-qty-btn" data-card-qty-step="1" aria-label="Increase quantity">+</button>
                    </div>

                    <button type="submit" class="pill pill-sm product-add-btn" data-add-to-cart-btn>
                        <svg class="product-btn-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M5.5 6.5h11l-1.1 8.2a1.5 1.5 0 0 1-1.49 1.3H8.09a1.5 1.5 0 0 1-1.49-1.3L5.5 6.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                            <path d="M8 6.5V5a2.5 2.5 0 0 1 5 0v1.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                        <span data-add-label>Add to Cart</span>
                    </button>
                </div>

                <div class="product-shop-actions">
                    <button type="submit" name="buy_now" value="1" class="pill pill-sm product-buy-btn">
                        <span>Buy Now</span>
                    </button>
                    <a href="{{ $product->url() }}" class="product-cta" data-product-transition-link>View product <x-storefront.liquid-icon name="out"/></a>
                </div>
            </form>
        @else
            <div class="product-unavailable-box">
                <p class="product-unavailable-note">{{ $stockInfo['badge_label'] }}</p>
                <a href="{{ $product->url() }}" class="product-cta" data-product-transition-link>View product <x-storefront.liquid-icon name="out"/></a>
            </div>
        @endif
    </div>
</article>
