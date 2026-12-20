{{-- Filter card (reference: "Filter" panel with pill chips and Reset / Apply). --}}
@php($hasFilters = $activeCategory || $activeTag)
<form method="GET" action="{{ route('storefront.products.index') }}" class="surface p-5" aria-labelledby="filter-heading">
    @if ($term)
        <input type="hidden" name="q" value="{{ $term }}">
    @endif
    @if ($sort !== 'relevance')
        <input type="hidden" name="sort" value="{{ $sort }}">
    @endif

    <div class="flex items-center justify-between">
        <h2 id="filter-heading" class="flex items-center gap-2 text-base font-semibold text-ink">
            <x-storefront.icon name="filter" class="h-[1.125rem] w-[1.125rem] text-muted" /> Filter
        </h2>
        @if ($hasFilters)
            <a href="{{ route('storefront.products.index', array_filter(['q' => $term])) }}" class="btn-icon h-8 w-8 text-muted hover:bg-canvas hover:text-ink" aria-label="Clear filters">
                <x-storefront.icon name="x" class="h-4 w-4" stroke="2" />
            </a>
        @endif
    </div>

    <fieldset class="mt-5">
        <legend class="caption">Category</legend>
        <div class="mt-3 flex flex-wrap gap-2">
            <label>
                <input type="radio" name="category" value="" class="peer sr-only" @checked(! $activeCategory)>
                <span class="chip">All</span>
            </label>
            @foreach ($categories as $category)
                <label>
                    <input type="radio" name="category" value="{{ $category->slug }}" class="peer sr-only" @checked($activeCategory?->id === $category->id)>
                    <span class="chip">{{ $category->name }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    @if ($tags->isNotEmpty())
        <div class="mt-6 border-t border-line-soft pt-5">
            <fieldset>
                <legend class="caption">Tags</legend>
                <div class="mt-3 flex flex-wrap gap-2">
                    <label>
                        <input type="radio" name="tag" value="" class="peer sr-only" @checked(! $activeTag)>
                        <span class="chip">Any</span>
                    </label>
                    @foreach ($tags as $tag)
                        <label>
                            <input type="radio" name="tag" value="{{ $tag->slug }}" class="peer sr-only" @checked($activeTag?->id === $tag->id)>
                            <span class="chip">{{ $tag->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>
    @endif

    <div class="mt-7 grid grid-cols-2 gap-3">
        <a href="{{ route('storefront.products.index') }}" class="btn-secondary">Reset</a>
        <button type="submit" class="btn-accent">Apply</button>
    </div>
</form>
