@extends('storefront.layouts.app')
@section('room', 'products')
@section('content')
    <section class="container-page range">
        <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> {{ $store->brand_name }}</p>
        <h1>Our <em>products.</em></h1>
        <nav class="filters" aria-label="Product category">
            <a href="{{ route('storefront.products.index') }}" @unless($selection)aria-current="page"@endunless>All products</a>
            @foreach($categories as $category)
                <a href="{{ route('storefront.products.index', ['family' => $category->slug]) }}" @if($category === $selection)aria-current="page"@endif>{{ $category->name }}</a>
            @endforeach
        </nav>
        @include('storefront.partials.range', ['categories' => $visible])
    </section>
    @include('storefront.partials.partner')
@endsection
