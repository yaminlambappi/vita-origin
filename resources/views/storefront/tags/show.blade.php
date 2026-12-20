@extends('storefront.layouts.app')

@section('content')
    <x-storefront.page-header :title="$tag->name" eyebrow="Tag">
        Products tagged “{{ $tag->name }}”.
    </x-storefront.page-header>

    <div class="container-page py-10">
        @include('storefront.partials.product-grid', ['columns' => 'lg:grid-cols-3'])
    </div>
@endsection
