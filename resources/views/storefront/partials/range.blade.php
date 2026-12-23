<div class="gallery">
    @forelse($categories as $category)
        @foreach($category->services as $product)
            <a href="{{ $product->url() }}" class="product" data-family="{{ $category->slug }}">
                <div class="waterline">
                    @if($cover = $product->mediaItems()[0] ?? null)
                        <x-storefront.catalog-media :item="$cover" :label="$product->name" :controls="false"/>
                    @elseif(app()->environment('local', 'testing') && in_array($category->slug, ['water','electrolyte','juice'], true))
                        <img loading="lazy" class="pack" src="{{ asset('liquid/'.$category->slug.'.webp') }}" alt="">
                    @else
                        <img src="{{ asset('img/logo.svg') }}" alt="">
                    @endif
                </div>
                <h3>{{ $product->name }}</h3>
                <span>View product <x-storefront.liquid-icon name="out"/></span>
            </a>
        @endforeach
    @empty
        <p>Contact our team for product availability.</p>
    @endforelse
</div>
