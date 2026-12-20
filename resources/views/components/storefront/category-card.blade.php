@props(['category'])
@php($image = $category->imageUrl())
<article {{ $attributes->class(['surface card-hover group relative flex p-3', 'flex-col' => $image, 'items-center gap-4' => ! $image]) }}>
    @if ($image)
        <div class="media-frame aspect-[16/10]">
            <img src="{{ $image }}" alt="" loading="lazy" decoding="async" width="960" height="600" class="h-full w-full object-cover transition-transform duration-500 ease-soft group-hover:scale-[1.03]">
        </div>
    @else
        <span class="media-frame flex h-14 w-14 shrink-0 items-center justify-center rounded-xl text-brand-700 transition-colors duration-200 group-hover:text-brand-600" aria-hidden="true">
            <x-storefront.icon name="grid" class="h-6 w-6" stroke="1.5" />
        </span>
    @endif
    <div @class(['flex min-w-0 flex-1 items-center justify-between gap-3', 'px-2 pb-1.5 pt-4' => $image, 'pr-1' => ! $image])>
        <div class="min-w-0">
            <h3 @class(['text-[15.5px] font-semibold leading-snug tracking-tight text-ink', 'truncate' => $image, 'line-clamp-2' => ! $image])>
                <a href="{{ $category->url() }}" class="after:absolute after:inset-0 after:rounded-card focus:outline-none">{{ $category->name }}</a>
            </h3>
            @isset($category->products_count)
                <p class="mt-0.5 text-sm text-muted">{{ $category->products_count }} {{ \Illuminate\Support\Str::plural('product', $category->products_count) }}</p>
            @endisset
        </div>
        @if ($image)
            <span class="btn-icon h-9 w-9 shrink-0 bg-canvas text-ink group-hover:bg-brand-600 group-hover:text-white" aria-hidden="true">
                <x-storefront.icon name="arrow-right" class="h-4 w-4" stroke="2" />
            </span>
        @endif
    </div>
</article>
