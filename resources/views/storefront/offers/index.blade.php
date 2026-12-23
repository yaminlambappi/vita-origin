@extends('storefront.layouts.app')
@section('room', 'offers')
@section('content')
    <section class="container-page range">
        <h1>Partnerships</h1>
        @if($studioCopy['offers_intro'])<p class="lead">{{ $studioCopy['offers_intro'] }}</p>@endif
        @foreach($offerCatalog as $slug => $offer)
            <article class="scene">
                <h2>{{ $offer['title'] }}</h2>
                <p>{{ $offer['summary'] }}</p>
                <a class="pill" href="{{ route('storefront.offers.show', $slug) }}">View details <x-storefront.liquid-icon name="next"/></a>
            </article>
        @endforeach
    </section>
    @include('storefront.partials.partner')
@endsection
