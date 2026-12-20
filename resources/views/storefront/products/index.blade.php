@extends('storefront.layouts.app')

@section('content')
    <x-storefront.page-header :title="$title">
        @if ($activeCategory?->description)
            {{ \App\Support\Markdown::plain($activeCategory->description, 220) }}
        @elseif (! $term && ! $activeTag)
            Templates, starter kits, SaaS boilerplates, business systems and design assets — each with clear licensing, documentation and a live preview where available.
        @endif

        <x-slot:actions>
            <form action="{{ route('storefront.products.index') }}" method="GET" role="search" class="search-pill max-w-xl">
                <label for="catalog-search" class="sr-only">Search products</label>
                <x-storefront.icon name="search" class="h-[1.125rem] w-[1.125rem] shrink-0 text-muted-soft" stroke="2" />
                <input id="catalog-search" type="search" name="q" value="{{ $term }}" placeholder="Search by name, technology or category">
                @if ($activeCategory)<input type="hidden" name="category" value="{{ $activeCategory->slug }}">@endif
                <button type="submit">Search</button>
            </form>
        </x-slot:actions>
    </x-storefront.page-header>

    <div class="container-page grid gap-8 py-10 lg:grid-cols-12 lg:gap-10">
        <aside class="lg:col-span-4 xl:col-span-3" aria-label="Filters">
            <button type="button" class="btn-secondary w-full justify-between lg:hidden" data-filter-toggle aria-expanded="false" aria-controls="filter-panel">
                <span class="inline-flex items-center gap-2"><x-storefront.icon name="filter" class="h-4 w-4" /> Filters</span>
                @if ($activeCategory || $activeTag)
                    <span class="badge bg-brand-600 text-white">{{ ($activeCategory ? 1 : 0) + ($activeTag ? 1 : 0) }}</span>
                @else
                    <x-storefront.icon name="chevron-down" class="h-4 w-4" />
                @endif
            </button>
            <div id="filter-panel" class="mt-4 hidden lg:sticky lg:top-24 lg:mt-0 lg:block" data-filter-panel>
                @include('storefront.partials.filter-panel')
            </div>
            <noscript><style>[data-filter-panel] { display: block !important; }</style></noscript>
        </aside>

        <div class="lg:col-span-8 xl:col-span-9">
            @include('storefront.partials.product-grid', ['columns' => 'xl:grid-cols-3'])

            @if ($products->isEmpty())
                <x-storefront.empty-state :title="'No products match ' . ($term ? '“' . $term . '”' : 'these filters')" body="Try a broader search, check the spelling, or browse by category.">
                    <a href="{{ route('storefront.products.index') }}" class="btn-secondary">View all products</a>
                    <a href="{{ route('storefront.contact') }}" class="btn-ghost">Ask us a question</a>
                </x-storefront.empty-state>

                @if ($suggestions->isNotEmpty())
                    <h2 class="mt-14 text-lg font-semibold">You might be interested in</h2>
                    <div class="mt-6 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($suggestions as $product)
                            <x-storefront.product-card :product="$product" />
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
