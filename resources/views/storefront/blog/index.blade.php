@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'journal')

@section('content')
    <x-storefront.page-header
        :title="$studioCopy['journal_title']"
        eyebrow="Insights"
        study="signal">
        {{ $studioCopy['journal_lead'] }}
    </x-storefront.page-header>

    <section class="scene journal-room" data-palette="paper" aria-label="Journal index">
        <div class="container-page">
            <form class="journal-search" role="search" method="GET" action="{{ route('storefront.blog.index') }}">
                <label for="writing-search" class="eyebrow">Search the journal</label>
                <div class="journal-search-row">
                    <input class="input" type="search" id="writing-search" name="q" value="{{ $search }}" maxlength="150">
                    <button class="transmit" type="submit"><span>Search</span><i aria-hidden="true"></i></button>
                </div>
            </form>

            @if ($posts->isNotEmpty())
                <div class="journal-index">
                    @foreach ($posts as $post)
                        <x-storefront.post-card :post="$post" />
                    @endforeach
                </div>
                @include('storefront.partials.pagination', ['paginator' => $posts])
            @elseif ($search !== '')
                <x-storefront.empty-state icon="search" :title="'No articles matched “'.$search.'”.'">
                    <a class="text-link" href="{{ route('storefront.blog.index') }}">Show all articles</a>
                </x-storefront.empty-state>
            @else
                <x-storefront.empty-state icon="book" :title="$studioCopy['journal_empty_title']" :body="$studioCopy['journal_empty_body']">
                    <a href="{{ route('storefront.services.index') }}" class="transmit"><span>View services</span><i aria-hidden="true"></i></a>
                </x-storefront.empty-state>
            @endif
        </div>
    </section>
@endsection
