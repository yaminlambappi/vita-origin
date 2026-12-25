@extends('storefront.layouts.app')
@section('room', 'products')
@section('content')
    @php
        $activeFamily = $selection?->slug ?? 'water';
        $totalProducts = $visible->sum(fn ($c) => $c->services->count());
        $allProductsCount = $categories->sum(fn ($c) => $c->services->count());
    @endphp

    <section class="catalog-hero" data-family="{{ $activeFamily }}" data-catalog-hero aria-labelledby="catalog-title">
        <div class="swell" aria-hidden="true"></div>
        <div class="container-page catalog-hero-stage">
            <div class="catalog-hero-copy">
                <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> {{ $store->brand_name }} · Product Catalogue</p>
                <h1 id="catalog-title" data-catalog-headline>
                    @if($selection)
                        {{ $selection->name }} <em>range.</em>
                    @elseif(!empty($studioCopy['services_title']) && $studioCopy['services_title'] !== 'Our products')
                        {{ $studioCopy['services_title'] }}
                    @else
                        Our <em>products.</em>
                    @endif
                </h1>
                <p class="lead" data-catalog-lead>
                    @if($selection && $selection->summary)
                        {{ $selection->summary }}
                    @elseif(!empty($studioCopy['services_lead']))
                        {{ $studioCopy['services_lead'] }}
                    @else
                        Explore our packaged drinking water, electrolyte drinks, and fruit juices — each family crafted under strict batch control and released by quality assurance before distribution.
                    @endif
                </p>

                <div class="catalog-toolbar">
                    <nav class="filters" aria-label="Product category" data-catalog-nav>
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
                    <form method="GET" action="{{ route('storefront.products.index') }}" style="margin-top:1rem;display:flex;gap:.6rem;flex-wrap:wrap;align-items:center">
                        @if($selection)<input type="hidden" name="family" value="{{ $selection->slug }}">@endif
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search beverages by name or flavor…" aria-label="Search products" class="input" style="max-width:280px;padding:.45rem .8rem;font-size:.88rem">
                        <select name="sort" aria-label="Sort products" class="input" style="max-width:190px;padding:.45rem .8rem;font-size:.88rem">
                            <option value="featured" @selected(request('sort', 'featured') === 'featured')>Sort: Featured</option>
                            <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: Low to High</option>
                            <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: High to Low</option>
                            <option value="name" @selected(request('sort') === 'name')>Name: A to Z</option>
                        </select>
                        <button type="submit" class="pill pill-ghost" style="padding:.45rem .9rem;font-size:.85rem">Filter</button>
                        @if(request()->filled('q') || request()->filled('sort'))
                            <a href="{{ route('storefront.products.index', $selection ? ['family' => $selection->slug] : []) }}" class="pill pill-ghost" style="padding:.45rem .9rem;font-size:.85rem">Reset</a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="catalog-hero-bottles" aria-hidden="true" data-catalog-bottles>
                @foreach($categories as $cat)
                    @if(in_array($cat->slug, ['water', 'electrolyte', 'juice'], true))
                        <img src="{{ asset('liquid/'.$cat->slug.'.webp') }}" alt="" loading="eager" data-hero-bottle="{{ $cat->slug }}" class="catalog-trio-bottle {{ (!$selection || $selection->slug === $cat->slug) ? 'is-active' : 'is-muted' }}">
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    <section class="container-page range catalog-discovery" id="catalog-discovery" aria-live="polite">
        <div class="catalog-status-bar" data-catalog-status>
            <p class="catalog-result-summary">
                Showing <strong>{{ $totalProducts }}</strong> {{ \Illuminate\Support\Str::plural('product', $totalProducts) }}
                @if($selection)
                    in <strong>{{ $selection->name }}</strong>
                @else
                    across <strong>{{ $categories->count() }}</strong> beverage {{ \Illuminate\Support\Str::plural('family', $categories->count()) }}
                @endif
            </p>
            @if($selection)
                <a href="{{ route('storefront.products.index') }}" class="family-filter-jump" data-async-family="">
                    Show all beverage families <x-storefront.liquid-icon name="prev"/>
                </a>
            @endif
        </div>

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
