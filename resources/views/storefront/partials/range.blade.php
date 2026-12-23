@php
    $grouped = $grouped ?? false;
@endphp

@if($grouped && $categories->count() > 1)
    <div class="family-groups" data-catalog-groups>
        @foreach($categories as $category)
            <section class="family-cluster" data-family="{{ $category->slug }}" data-family-group="{{ $category->slug }}" aria-labelledby="cluster-{{ $category->slug }}">
                <header class="family-cluster-head">
                    <div class="family-cluster-copy">
                        <p class="eyebrow"><x-storefront.liquid-icon :name="$category->slug"/> {{ $category->name }}</p>
                        <h2 id="cluster-{{ $category->slug }}">{{ $category->name }} <em>collection.</em></h2>
                        @if($category->summary)
                            <p class="lead">{{ $category->summary }}</p>
                        @endif
                    </div>
                    <div class="family-cluster-meta">
                        <span class="family-count-pill">{{ $category->services->count() }} {{ \Illuminate\Support\Str::plural('product', $category->services->count()) }}</span>
                        <a class="family-filter-jump" href="{{ route('storefront.products.index', ['family' => $category->slug]) }}" data-async-family="{{ $category->slug }}">
                            Focus {{ strtolower($category->name) }} <x-storefront.liquid-icon name="next"/>
                        </a>
                    </div>
                </header>
                <div class="gallery">
                    @foreach($category->services as $idx => $product)
                        <x-storefront.liquid-product-card :product="$product" :category="$category" :index="$idx" />
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@else
    <div class="gallery" data-catalog-grid>
        @forelse($categories as $category)
            @foreach($category->services as $idx => $product)
                <x-storefront.liquid-product-card :product="$product" :category="$category" :index="$idx" />
            @endforeach
        @empty
            <div class="empty-plate" data-catalog-empty>
                <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Catalogue</p>
                <h3>No products match this selection.</h3>
                <p class="lead">Contact our commercial team for product availability and pack specifications.</p>
                <a class="pill" href="{{ route('storefront.products.index') }}">All products <x-storefront.liquid-icon name="next"/></a>
            </div>
        @endforelse
    </div>
@endif
