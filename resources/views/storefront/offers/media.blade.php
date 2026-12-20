@if ($cover = $offer['media_items'][0] ?? null)
    <x-storefront.catalog-media :item="$cover" :label="$offer['title'].' video'" class="offer-media" width="960" height="640" />
@else
    <img class="offer-media" src="{{ $offer['media_url'] }}" alt="{{ $offer['title'] }}" width="960" height="640" loading="lazy" decoding="async">
@endif
