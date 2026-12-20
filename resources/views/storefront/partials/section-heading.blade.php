<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between sm:gap-8">
    <div class="max-w-2xl">
        @if (! empty($eyebrow))
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h2 class="section-title {{ ! empty($eyebrow) ? 'mt-3' : '' }}">{{ $title }}</h2>
        @if (! empty($intro))
            <p class="lead mt-3">{{ $intro }}</p>
        @endif
    </div>
    @if (! empty($link))
        <a href="{{ $link }}" class="group inline-flex shrink-0 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800">
            {{ $linkLabel ?? 'View all' }}
            <x-storefront.icon name="arrow-right" class="h-4 w-4 transition-transform duration-300 ease-soft group-hover:translate-x-0.5" stroke="2" />
        </a>
    @endif
</div>
