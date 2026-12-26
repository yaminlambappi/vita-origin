@php
    $grouped = $grouped ?? false;
    $bgWords = [
        'water' => 'PURE',
        'electrolyte' => 'HYDRATE',
        'juice' => 'FRESH',
    ];
    $singleFamily = $categories->count() === 1 ? $categories->first()?->slug : null;
    $canvasWord = $bgWords[$singleFamily] ?? 'REFRESH';
@endphp

@if($grouped && $categories->count() > 1)
    <div class="family-groups" data-catalog-groups>
        @foreach($categories as $category)
            @php
                $word = $bgWords[$category->slug] ?? 'ORIGIN';
            @endphp
            <section class="family-cluster editorial-canvas" data-family="{{ $category->slug }}" data-family-group="{{ $category->slug }}" data-bg-word="{{ $word }}" aria-labelledby="cluster-{{ $category->slug }}">
                <span class="editorial-bg-word" aria-hidden="true">{{ $word }}</span>
                <header class="family-cluster-head family-cluster-head--compact">
                    <div class="family-cluster-title-inline">
                        <span class="family-cluster-num">0{{ $loop->iteration }}</span>
                        <h2 id="cluster-{{ $category->slug }}">{{ $category->name }} <em>collection.</em></h2>
                        @if($category->summary)
                            <span class="family-cluster-summary">{{ $category->summary }}</span>
                        @endif
                    </div>
                    <div class="family-cluster-meta">
                        <span class="family-count-pill">{{ $category->services->count() }} {{ \Illuminate\Support\Str::plural('product', $category->services->count()) }}</span>
                        <a class="family-filter-jump" href="{{ route('storefront.products.index', ['family' => $category->slug]) }}" data-async-family="{{ $category->slug }}">
                            Focus {{ strtolower($category->name) }} <x-storefront.liquid-icon name="next"/>
                        </a>
                    </div>
                </header>
                <div class="gallery gallery--borderless">
                    @foreach($category->services as $idx => $product)
                        <x-storefront.liquid-product-card :product="$product" :category="$category" :index="$idx" />
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@else
    <div class="editorial-canvas" data-editorial-canvas data-bg-word="{{ $canvasWord }}">
        <span class="editorial-bg-word" data-canvas-bg-word aria-hidden="true">{{ $canvasWord }}</span>
        <div class="gallery gallery--borderless" data-catalog-grid>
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
    </div>
@endif
