{{-- Shared product grid with sort chips. Expects $products (paginator), $sorts, $sort. --}}
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-sm text-muted" aria-live="polite">
        @if ($products->total() > 0)
            <span class="font-medium text-ink">{{ $products->total() }}</span> {{ \Illuminate\Support\Str::plural('product', $products->total()) }}
            @if ($products->lastPage() > 1)
                <span class="text-muted-soft">· showing {{ $products->firstItem() }}–{{ $products->lastItem() }}</span>
            @endif
        @endif
    </p>
    @if ($products->total() > 1)
        <div class="-mx-5 overflow-x-auto px-5 sm:mx-0 sm:px-0" role="group" aria-label="Sort products">
            <div class="flex w-max gap-2">
                @foreach ($sorts as $value => $label)
                    <a href="{{ request()->fullUrlWithQuery(['sort' => $value === 'relevance' ? null : $value, 'page' => null]) }}"
                        @class(['chip whitespace-nowrap', 'chip-active' => $sort === $value]) @if ($sort === $value) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </div>
    @endif
</div>

@if ($products->isNotEmpty())
    <div class="mt-8 grid gap-6 sm:grid-cols-2 {{ $columns ?? 'xl:grid-cols-3' }}">
        @foreach ($products as $product)
            <x-storefront.product-card :product="$product" heading-level="h2" :eager="$loop->index < 3" />
        @endforeach
    </div>
    @include('storefront.partials.pagination', ['paginator' => $products])
@endif
