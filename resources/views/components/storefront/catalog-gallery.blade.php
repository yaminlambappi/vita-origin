@props(['items'])

@if ($items)
    <section class="scene service-body" aria-labelledby="catalog-gallery-title">
        <div class="container-page">
            <h2 class="chapter-title" id="catalog-gallery-title">Gallery</h2>
            <div class="catalog-media-grid">
                @foreach ($items as $item)
                    <figure class="catalog-media-item">
                        <x-storefront.catalog-media :item="$item" :label="'Gallery video '.$loop->iteration" />
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif
