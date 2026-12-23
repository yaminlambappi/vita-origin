@props(['product', 'category' => null, 'index' => 0])
@php
    $cat = $category ?? $product->category;
    $family = $cat?->slug ?: $product->familySlug();
    $familyName = $cat?->name ?: 'Beverage';
    $cover = $product->mediaItems()[0] ?? null;
    $specs = array_slice($product->deliverables ?: ($product->features ?: []), 0, 2);
@endphp
<a href="{{ $product->url() }}" class="product" data-family="{{ $family }}" data-product="{{ $product->slug }}" data-product-card data-tilt-card style="--card-index:{{ $index }}">
    <div class="waterline">
        <div class="waterline-orb" aria-hidden="true"></div>
        @if($cover)
            <x-storefront.catalog-media :item="$cover" :label="$product->name" :controls="false" class="pack"/>
        @elseif(app()->environment('local', 'testing') && in_array($family, ['water','electrolyte','juice'], true))
            <img loading="lazy" class="pack" src="{{ asset('liquid/'.$family.'.webp') }}" alt="">
        @else
            <div class="waterline-monogram" aria-hidden="true">
                <x-storefront.liquid-icon :name="$family" />
            </div>
        @endif
        <small class="waterline-tag"><x-storefront.liquid-icon :name="$family"/> {{ $familyName }}</small>
    </div>
    <div class="product-body">
        <h3>{{ $product->name }}</h3>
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
        <span class="product-cta">View product <x-storefront.liquid-icon name="out"/></span>
    </div>
</a>
