@extends('storefront.layouts.app')
@section('room', 'products')
@section('content')
    @php
        $activeFamily = $selection?->slug ?? 'water';
        $totalProducts = $visible->sum(fn ($c) => $c->services->count());
        $allProductsCount = $categories->sum(fn ($c) => $c->services->count());
    @endphp

    <section class="catalog-hero catalog-hero--minimal editorial-section" data-family="{{ $activeFamily }}" data-catalog-hero aria-labelledby="catalog-title">
        @php
            $catHeroWord = ['water' => 'PURE', 'electrolyte' => 'HYDRATE', 'juice' => 'FRESH'][$selection?->slug ?? ''] ?? 'REFRESH';
        @endphp
        <span class="editorial-bg-word editorial-bg-word--hero" data-catalog-bg-word aria-hidden="true">{{ $catHeroWord }}</span>
        <div class="container-page catalog-editorial-bar">
            <div class="catalog-editorial-top">
                <div class="catalog-title-block">
                    <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> {{ $store->brand_name }} · Product Catalogue</p>
                    <div class="catalog-heading-row">
                        <h1 id="catalog-title" data-catalog-headline>
                            @if($selection)
                                {{ $selection->name }} <em>range.</em>
                            @elseif(!empty($studioCopy['services_title']) && $studioCopy['services_title'] !== 'Our products')
                                {{ $studioCopy['services_title'] }}
                            @else
                                Our <em>products.</em>
                            @endif
                        </h1>
                        <span class="catalog-count-tag" data-catalog-status>
                            Showing <strong>{{ $totalProducts }}</strong> {{ \Illuminate\Support\Str::plural('product', $totalProducts) }}
                            @if($selection)
                                in <strong>{{ $selection->name }}</strong>
                            @else
                                across <strong>{{ $categories->count() }}</strong> beverage {{ \Illuminate\Support\Str::plural('family', $categories->count()) }}
                            @endif
                        </span>
                    </div>
                    <p class="lead catalog-compact-lead" data-catalog-lead>
                        @if($selection && $selection->summary)
                            {{ $selection->summary }}
                        @elseif(!empty($studioCopy['services_lead']))
                            {{ $studioCopy['services_lead'] }}
                        @else
                            Explore our packaged drinking water, electrolyte drinks, and fruit juices — each family crafted under strict batch control and released by quality assurance before distribution.
                        @endif
                    </p>
                </div>

                <div class="catalog-hero-bottles catalog-hero-bottles--compact" aria-hidden="true" data-catalog-bottles>
                    @foreach($categories as $cat)
                        @if(in_array($cat->slug, ['water', 'electrolyte', 'juice'], true))
                            <img src="{{ asset('liquid/'.$cat->slug.'.webp') }}" alt="" loading="eager" data-hero-bottle="{{ $cat->slug }}" class="catalog-trio-bottle {{ (!$selection || $selection->slug === $cat->slug) ? 'is-active' : 'is-muted' }}">
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="catalog-toolbar catalog-toolbar--editorial">
                <nav class="filters filters--editorial" aria-label="Product category" data-catalog-nav>
                    <a href="{{ route('storefront.products.index') }}"
                       data-async-family=""
                       data-family-title="Our <em>products.</em>"
                       data-family-lead="Explore our packaged drinking water, electrolyte drinks, and fruit juices — each family crafted under strict batch control and released by quality assurance before distribution."
                       @unless($selection)aria-current="page"@endunless>
                        <x-storefront.liquid-icon name="waves"/>
                        <span>All products</span>
                        <small class="filter-count">{{ $allProductsCount }}</small>
                    </a>
                    @foreach($categories as $category)
                        <a href="{{ route('storefront.products.index', ['family' => $category->slug]) }}"
                           data-async-family="{{ $category->slug }}"
                           data-family="{{ $category->slug }}"
                           data-family-title="{{ e($category->name) }} <em>range.</em>"
                           data-family-lead="{{ e($category->summary) }}"
                           @if($category->is($selection))aria-current="page"@endif>
                            <x-storefront.liquid-icon :name="$category->slug"/>
                            <span>{{ $category->name }}</span>
                            <small class="filter-count">{{ $category->services->count() }}</small>
                        </a>
                    @endforeach
                </nav>
                <form method="GET" action="{{ route('storefront.products.index') }}" class="catalog-search-bar">
                    @if($selection)<input type="hidden" name="family" value="{{ $selection->slug }}">@endif
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search beverages…" aria-label="Search products" class="input catalog-search-input">
                    <select name="sort" aria-label="Sort products" class="input catalog-sort-select">
                        <option value="featured" @selected(request('sort', 'featured') === 'featured')>Sort: Featured</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: Low to High</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: High to Low</option>
                        <option value="name" @selected(request('sort') === 'name')>Name: A to Z</option>
                    </select>
                    <button type="submit" class="pill pill-sm">Apply</button>
                    @if(request()->filled('q') || request()->filled('sort') || $selection)
                        <a href="{{ route('storefront.products.index') }}" class="pill pill-sm pill-ghost" data-async-family="">Reset</a>
                    @endif
                </form>
            </div>
        </div>
    </section>

    <section class="container-page range catalog-discovery" id="catalog-discovery" aria-live="polite">
        <div class="catalog-loading" data-catalog-loading hidden role="status" aria-label="Loading products">
            <div class="catalog-shimmer-grid">
                <div class="shimmer-card"></div><div class="shimmer-card"></div><div class="shimmer-card"></div>
            </div>
        </div>

        <div class="catalog-error" data-catalog-error hidden role="alert">
            <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Connection notice</p>
            <h3>We could not refresh the category view.</h3>
            <p class="lead">Please try again or open the category link directly.</p>
            <button type="button" class="pill" data-catalog-retry>Retry <x-storefront.liquid-icon name="next"/></button>
        </div>

        <div id="catalog-stage" data-catalog-stage>
            @include('storefront.partials.range', ['categories' => $visible, 'grouped' => ! $selection])
        </div>
    </section>

    @include('storefront.partials.partner')
@endsection
