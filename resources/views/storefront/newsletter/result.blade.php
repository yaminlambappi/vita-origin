@extends('storefront.layouts.app', ['private' => true])

@section('content')
    <x-storefront.status-card :heading="$heading" :body="$body" icon="mail" kicker="Newsletter">
        <a href="{{ route('storefront.home') }}" class="btn-secondary mt-8">Back to the homepage</a>
    </x-storefront.status-card>
@endsection
