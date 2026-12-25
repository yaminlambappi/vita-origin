@props(['product', 'category' => null, 'index' => 0])
@php
    $cat = $category ?? ($product->relationLoaded('category') ? $product->category : null);
    if ($cat && ! $product->relationLoaded('category')) {
        $product->setRelation('category', $cat);
    }
    $family = $cat?->slug ?: $product->familySlug();
    $familyName = $cat?->name ?: 'Beverage';
    $cover = $product->mediaItems()[0] ?? null;
    $specs = array_slice($product->deliverables ?: ($product->features ?: []), 0, 2);
    $pricingSvc = app(\App\Domain\Sales\PricingResolutionService::class);
    $erpItem = $pricingSvc->resolveItemForService($product);
    $stockInfo = $pricingSvc->availableStockForItem($erpItem);
    $retailPrice = (float) ($erpItem->retail_price > 0 ? $erpItem->retail_price : 20.00);
    $cartonUnits = max(1, (int) ($erpItem->units_per_carton ?: 12));
    $caseUnits = max(1, (int) ($erpItem->units_per_case ?: 24));
@endphp
<article class="product" data-family="{{ $family }}" data-product="{{ $product->slug }}" data-product-card data-tilt-card style="--card-index:{{ $index }}">
    <a href="{{ $product->url() }}" class="waterline" style="display:block;text-decoration:none;color:inherit">
        <div class="waterline-orb" aria-hidden="true"></div>
        @if($cover)
            <x-storefront.catalog-media :item="$cover" :label="$product->name" :controls="false" class="pack"/>
        @elseif(in_array($family, ['water','electrolyte','juice'], true))
            <img loading="lazy" class="pack" src="{{ asset('liquid/'.$family.'.webp') }}" alt="">
        @else
            <div class="waterline-monogram" aria-hidden="true">
                <x-storefront.liquid-icon :name="$family" />
            </div>
        @endif
        <small class="waterline-tag"><x-storefront.liquid-icon :name="$family"/> {{ $familyName }}</small>
    </a>
    <div class="product-body">
        <div style="display:flex;align-items:baseline;justify-content:space-between;gap:.5rem;flex-wrap:wrap">
            <h3><a href="{{ $product->url() }}" style="color:inherit;text-decoration:none">{{ $product->name }}</a></h3>
            <span class="mono" data-card-price style="font-weight:700;font-size:.95rem;color:#9de1ff">BDT {{ number_format($retailPrice, 2) }}</span>
        </div>
        <div style="display:flex;align-items:center;gap:.5rem;margin:.25rem 0 .5rem;font-size:.78rem">
            <span style="padding:.15rem .55rem;border-radius:999px;background:{{ $stockInfo['is_purchasable'] ? 'rgba(52,211,153,.16)' : 'rgba(248,113,113,.18)' }};color:{{ $stockInfo['is_purchasable'] ? '#6ee7b7' : '#fca5a5' }};font-weight:600" data-stock-badge>
                {{ $stockInfo['badge_label'] }}
            </span>
            <span style="opacity:.72">{{ (int) ($erpItem->volume_ml ?: 500) }} ml · SKU: {{ $erpItem->sku }}</span>
        </div>
        @if($product->tagline || $product->summary)
            <p class="product-summary">{{ $product->tagline ?: $product->summary }}</p>
        @endif
        @if($specs)
            <ul class="product-specs" aria-label="Product highlights">
                @foreach($specs as $spec)
                    <li>{{ $spec }}</li>
                @endforeach
            </ul>
        @endif

        @if($stockInfo['is_purchasable'])
            <form method="POST" action="{{ route('storefront.cart.add') }}" class="product-shop-form" style="margin-top:.75rem;padding-top:.75rem;border-top:1px solid rgba(157,225,255,.14);display:grid;gap:.5rem">
                @csrf
                <input type="hidden" name="service_id" value="{{ $product->id }}">
                <input type="hidden" name="item_id" value="{{ $erpItem->id }}">
                <div style="display:grid;grid-template-columns:1fr 76px;gap:.45rem">
                    <select name="pack_unit" aria-label="Packaging format for {{ $product->name }}" class="input" style="padding:.38rem .55rem;font-size:.8rem;min-height:36px">
                        <option value="bottle">Single Bottle (BDT {{ number_format($retailPrice, 2) }})</option>
                        <option value="carton">Carton ({{ $cartonUnits }}× — BDT {{ number_format($retailPrice * $cartonUnits, 2) }})</option>
                        <option value="case">Case ({{ $caseUnits }}× — BDT {{ number_format($retailPrice * $caseUnits, 2) }})</option>
                    </select>
                    <input type="number" name="quantity" value="1" min="1" max="500" aria-label="Quantity for {{ $product->name }}" class="input" style="padding:.38rem .5rem;font-size:.82rem;min-height:36px;text-align:center">
                </div>
                <div style="display:flex;gap:.45rem;flex-wrap:wrap">
                    <button type="submit" class="pill" style="flex:1;justify-content:center;padding:.45rem .75rem;font-size:.82rem">Add to Cart</button>
                    <button type="submit" name="buy_now" value="1" class="pill pill-ghost" style="padding:.45rem .75rem;font-size:.82rem">Buy Now</button>
                </div>
            </form>
        @else
            <p style="margin-top:.75rem;font-size:.82rem;color:#fca5a5">Currently unavailable for immediate online purchase.</p>
        @endif

        <a href="{{ $product->url() }}" class="product-cta" style="margin-top:.55rem;display:inline-flex;align-items:center;gap:.35rem;text-decoration:none;color:inherit">View product <x-storefront.liquid-icon name="out"/></a>
    </div>
</article>
