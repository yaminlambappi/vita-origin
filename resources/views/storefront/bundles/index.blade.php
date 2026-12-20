@extends('storefront.layouts.app')

@section('content')
    <x-storefront.page-header title="Bundles" eyebrow="Better together">
        Products that work well together, priced lower than buying each one separately.
    </x-storefront.page-header>

    <div class="container-page py-12">
        @if ($bundles->isNotEmpty())
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($bundles as $bundle)
                    <x-storefront.bundle-card :bundle="$bundle" />
                @endforeach
            </div>
        @else
            <x-storefront.empty-state icon="cube" title="No bundles available yet" body="Bundles will appear here as the catalogue grows.">
                <a href="{{ route('storefront.products.index') }}" class="btn-secondary">Browse products</a>
            </x-storefront.empty-state>
        @endif
    </div>
@endsection
