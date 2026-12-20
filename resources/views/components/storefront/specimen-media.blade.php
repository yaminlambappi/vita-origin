@props(['offer'])

<span class="specimen-visual" aria-hidden="true">
    <span class="specimen-picture">
        @if ($cover = $offer['media_items'][0] ?? null)
            <x-storefront.catalog-media :item="$cover" :controls="false" class="specimen-object" width="640" height="640" />
        @else
            <img class="specimen-object" src="{{ $offer['media_url'] }}" alt="" width="640" height="640" decoding="async" loading="lazy">
        @endif
    </span>
    <svg class="specimen-outline specimen-outline-desktop" viewBox="0 0 407 411" preserveAspectRatio="none" focusable="false">
        <use href="#specimen-shape-desktop" />
    </svg>
    <svg class="specimen-outline specimen-outline-mobile" viewBox="0 0 187 188" preserveAspectRatio="none" focusable="false">
        <use href="#specimen-shape-mobile" />
    </svg>
</span>
