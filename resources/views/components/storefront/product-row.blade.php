{{-- Compact horizontal product card (reference: small list cards). --}}
@props(['product', 'href' => null, 'action' => 'arrow-right', 'actionLabel' => null, 'meta' => null, 'showPrice' => true])
@php
    $cover = $product->getFirstMedia('cover');
    $image = $cover ? ($cover->hasGeneratedConversion('thumb') ? $cover->getUrl('thumb') : $cover->getUrl()) : null;
    $category = $product->relationLoaded('categories') ? $product->categories->first() : null;
    $href ??= $product->url();
@endphp
<article {{ $attributes->class('surface card-hover group relative flex items-center gap-4 p-2.5 pr-3 sm:pr-4') }}>
    <div class="media-frame h-16 w-20 shrink-0 rounded-xl sm:h-[4.5rem] sm:w-24">
        @if ($image)
            <img src="{{ $image }}" alt="" loading="lazy" decoding="async" width="480" height="360" class="h-full w-full object-cover">
        @else
            <div class="flex h-full w-full items-center justify-center" aria-hidden="true">
                <span class="display text-2xl text-brand-700/30">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($product->name, 0, 1)) }}</span>
            </div>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <p class="caption truncate">{{ $meta ?? ($category->name ?? 'Product') }}</p>
        <h3 class="mt-0.5 truncate text-[15px] font-semibold text-ink">
            <a href="{{ $href }}" class="after:absolute after:inset-0 after:rounded-card focus:outline-none">{{ $product->name }}</a>
        </h3>
    </div>
    @if ($showPrice)
        <span class="hidden shrink-0 text-base font-semibold tracking-tight text-ink sm:block">{{ $product->formattedPrice() }}</span>
    @endif
    <span class="btn-icon h-9 w-9 bg-brand-600 text-white group-hover:bg-brand-700" aria-hidden="true">
        <x-storefront.icon :name="$action" class="h-4 w-4" stroke="2" />
    </span>
</article>
