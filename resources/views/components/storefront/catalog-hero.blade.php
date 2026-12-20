@props(['eyebrow', 'title', 'study' => 'knot'])
<section {{ $attributes->class('catalog-hero') }} aria-labelledby="catalog-title" data-palette="ink">
    <div class="container-page catalog-hero-grid">
        <div class="catalog-intro">
            <p class="catalog-label">{{ $eyebrow }}</p>
            <h1 id="catalog-title">{{ $title }}</h1>
            <div class="catalog-lead">{{ $slot }}</div>
            @isset($actions)<div class="catalog-actions">{{ $actions }}</div>@endisset
        </div>
        <div class="catalog-specimen">
            @isset($media)
                {{ $media }}
            @else
                <x-storefront.thread-study :form="$study" />
            @endisset
        </div>
    </div>
</section>
