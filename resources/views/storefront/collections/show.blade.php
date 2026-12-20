@extends('storefront.layouts.app')

@section('content')
    <x-storefront.page-header :title="$collection->name" eyebrow="Collection">
        {{ $collection->description }}
    </x-storefront.page-header>

    <div class="container-page py-10">
        @if ($collection->products->isNotEmpty())
            <p class="text-sm text-muted"><span class="font-medium text-ink">{{ $collection->products->count() }}</span> hand-picked {{ \Illuminate\Support\Str::plural('product', $collection->products->count()) }}</p>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($collection->products as $product)
                    <x-storefront.product-card :product="$product" heading-level="h2" :eager="$loop->index < 3" />
                @endforeach
            </div>
        @else
            <x-storefront.empty-state icon="sparkles" title="This collection is being prepared" body="Check back soon, or browse the full catalogue.">
                <a href="{{ route('storefront.products.index') }}" class="btn-secondary">Browse all products</a>
            </x-storefront.empty-state>
        @endif
    </div>
@endsection
