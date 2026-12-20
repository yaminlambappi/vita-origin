@props(['bundle', 'compact' => false])
@php
    $image = $bundle->imageUrl();
    $savings = $bundle->savingsCents();
    $products = $bundle->products;
@endphp
<article {{ $attributes->class('surface card-hover group relative flex flex-col p-3') }}>
    <div class="media-frame {{ $compact ? 'aspect-[16/9]' : 'aspect-[4/3]' }}">
        @if ($image)
            <img src="{{ $image }}" alt="" loading="lazy" decoding="async" width="960" height="720" class="h-full w-full object-cover transition-transform duration-500 ease-soft group-hover:scale-[1.03]">
        @else
            {{-- Stack of included product covers, or a soft placeholder. --}}
            <div class="flex h-full w-full items-center justify-center gap-2 p-6" aria-hidden="true">
                @foreach ($products->take(3) as $product)
                    @php($thumb = $product->getFirstMedia('cover'))
                    <div class="aspect-[4/3] w-1/3 overflow-hidden rounded-xl bg-white/70 shadow-soft ring-1 ring-white {{ $loop->index === 1 ? '-translate-y-2' : '' }}">
                        @if ($thumb)
                            <img src="{{ $thumb->hasGeneratedConversion('thumb') ? $thumb->getUrl('thumb') : $thumb->getUrl() }}" alt="" loading="lazy" class="h-full w-full object-cover">
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
        <div class="absolute left-3 top-3 flex gap-1.5">
            <span class="badge bg-white/95 text-ink shadow-soft">{{ $products->count() }} products</span>
            @if ($savings > 0)
                <span class="badge bg-brand-600 text-white shadow-soft">Save {{ money($savings) }}</span>
            @endif
        </div>
    </div>

    <div class="flex flex-1 flex-col px-2 pb-1.5 pt-4">
        <p class="caption">Bundle</p>
        <div class="mt-1 flex items-start justify-between gap-4">
            <h3 class="text-[17px] font-semibold leading-snug tracking-tight text-ink">
                <a href="{{ $bundle->url() }}" class="after:absolute after:inset-0 after:rounded-card focus:outline-none">{{ $bundle->name }}</a>
            </h3>
            <div class="shrink-0 text-right leading-tight">
                <span class="block text-lg font-semibold tracking-tight text-ink">{{ $bundle->formattedPrice() }}</span>
                @if ($savings > 0)
                    <span class="block text-xs text-muted-soft line-through">{{ money($bundle->individualTotalCents()) }}</span>
                @endif
            </div>
        </div>
        @if ($bundle->tagline)
            <p class="mt-2 line-clamp-2 text-sm leading-6 text-muted">{{ $bundle->tagline }}</p>
        @endif

        @unless ($compact)
            <ul class="mt-4 space-y-2 text-sm text-ink-soft">
                @foreach ($products->take(4) as $product)
                    <li class="flex items-center gap-2.5">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-storefront.icon name="check" class="h-3 w-3" stroke="2.5" /></span>
                        <span class="truncate">{{ $product->name }}</span>
                    </li>
                @endforeach
                @if ($products->count() > 4)
                    <li class="pl-7 text-muted">and {{ $products->count() - 4 }} more</li>
                @endif
            </ul>
        @endunless

        <div class="mt-auto pt-5">
            <span class="btn-accent w-full group-hover:bg-brand-700" aria-hidden="true">
                View bundle
                <x-storefront.icon name="arrow-right" class="h-4 w-4 transition-transform duration-300 ease-soft group-hover:translate-x-0.5" />
            </span>
        </div>
    </div>
</article>
