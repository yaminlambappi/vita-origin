@props(['product', 'headingLevel' => 'h3', 'eager' => false])
@php
    $cover = $product->getFirstMedia('cover');
    $image = $cover ? ($cover->hasGeneratedConversion('card') ? $cover->getUrl('card') : $cover->getUrl()) : null;
    $category = $product->relationLoaded('categories') ? $product->categories->first() : null;
    $technologies = array_slice($product->technologies ?? [], 0, 3);
    $isNew = $product->published_at && $product->published_at->greaterThan(now()->subDays(30));
@endphp
<article {{ $attributes->class('surface card-hover group relative flex flex-col p-3') }}>
    <div class="media-frame aspect-[4/3]">
        @if ($image)
            <img src="{{ $image }}" alt="" width="960" height="720" decoding="async" @unless ($eager) loading="lazy" @endunless
                class="h-full w-full object-cover transition-transform duration-500 ease-soft group-hover:scale-[1.03]">
        @else
            <div class="flex h-full w-full items-center justify-center" aria-hidden="true">
                <span class="display text-6xl text-brand-700/30">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($product->name, 0, 1)) }}</span>
            </div>
        @endif

        <div class="absolute left-3 top-3 flex gap-1.5">
            @if ($product->isOnSale())
                <span class="badge bg-white text-brand-700 shadow-soft">Sale</span>
            @elseif ($isNew)
                <span class="badge bg-white/95 text-ink shadow-soft">New</span>
            @endif
        </div>
    </div>

    <div class="flex flex-1 flex-col px-2 pb-1.5 pt-4">
        @if ($category)
            <p class="caption">{{ $category->name }}</p>
        @endif

        <div class="mt-1 flex items-start justify-between gap-4">
            <{{ $headingLevel }} class="text-[17px] font-semibold leading-snug tracking-tight text-ink">
                <a href="{{ $product->url() }}" class="rounded-sm after:absolute after:inset-0 after:rounded-card focus:outline-none focus-visible:ring-0">{{ $product->name }}</a>
            </{{ $headingLevel }}>
            <div class="shrink-0 text-right leading-tight">
                <span class="block text-lg font-semibold tracking-tight text-ink">{{ $product->formattedPrice() }}</span>
                @if ($product->isOnSale())
                    <span class="block text-xs text-muted-soft line-through">{{ $product->formattedRegularPrice() }}</span>
                @endif
            </div>
        </div>

        @if ($product->tagline || $product->short_description)
            <p class="mt-2 line-clamp-2 text-sm leading-6 text-muted">{{ $product->tagline ?: $product->short_description }}</p>
        @endif

        @if ($technologies)
            <ul class="mt-3 flex flex-wrap gap-1.5" aria-label="Technologies">
                @foreach ($technologies as $technology)
                    <li class="tag">{{ $technology }}</li>
                @endforeach
            </ul>
        @endif

        <div class="mt-auto pt-5">
            <span class="btn-accent w-full group-hover:bg-brand-700" aria-hidden="true">
                View product
                <x-storefront.icon name="arrow-right" class="h-4 w-4 transition-transform duration-300 ease-soft group-hover:translate-x-0.5" />
            </span>
        </div>
    </div>
</article>
