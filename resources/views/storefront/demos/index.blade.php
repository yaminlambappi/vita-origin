@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'service')

@section('content')
    <x-storefront.page-header :title="$studioCopy['demos_title']" study="ruled">{{ $studioCopy['demos_lead'] }}</x-storefront.page-header>

    @if ($clips)
        <section class="scene exhibition" data-palette="paper" aria-label="Sample work videos">
            <div class="container-page exhibit-list">
                <nav class="topic-index" aria-label="Filter sample work">
                    <a href="{{ route('storefront.demos') }}" @if (!$category) aria-current="page" @endif>All</a>
                    @foreach ($categories as $label)
                        <a href="{{ route('storefront.demos', ['category' => $label]) }}" @if ($category === $label) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                @if ($filtered)
                    @include('storefront.demos.tiles', ['clips' => $filtered])
                @else
                    <p>No sample work in this category yet.</p>
                @endif
            </div>
        </section>
    @else
        <div class="container-page journal-room">
            <x-storefront.empty-state icon="layers" :title="$studioCopy['demos_empty_title']" :body="$studioCopy['demos_empty_body']">
                <a class="text-link" href="{{ route('storefront.offers.index') }}">Browse offers</a>
            </x-storefront.empty-state>
        </div>
    @endif
@endsection
