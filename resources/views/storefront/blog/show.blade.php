@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'article')

@section('content')
    @if ($preview)
        <div class="draft-banner"><div class="container-page">Draft — this post is not published.</div></div>
    @endif

    <article class="journal-story">
        <section class="scene room-open room-ink" data-palette="ink" aria-labelledby="article-title">
            <div class="container-page room-open-grid">
                <p class="eyebrow">
                    @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time> · @endif
                    {{ $post->readingMinutes() }} min read
                    @if ($post->author) · {{ $post->author->name }} @endif
                </p>
                <h1 id="article-title" class="room-title is-narrow">{{ $post->title }}</h1>
                @if ($post->excerpt)
                    <p class="room-lead">{{ $post->excerpt }}</p>
                @endif
            </div>
            <div class="room-measure" aria-hidden="true"><x-storefront.signature :text="$post->title" /></div>
        </section>

        @if ($cover = $post->getFirstMedia('cover'))
            <section class="scene" data-palette="paper">
                <div class="container-page mt-10 max-w-5xl">
                    <figure class="specimen-frame" data-resolve>
                        <img src="{{ $cover->hasGeneratedConversion('large') ? $cover->getUrl('large') : $cover->getUrl() }}" alt="{{ $cover->getCustomProperty('alt') ?: $post->title }}" width="1600" height="900">
                        <x-storefront.quadtree :seed="$post->slug" />
                        <figcaption><span>Cover</span><span>{{ $post->readingMinutes() }} min read</span></figcaption>
                    </figure>
                </div>
            </section>
        @else
            <section class="scene" data-palette="paper">
                <div class="container-page mt-8 max-w-5xl">
                    <canvas class="article-field" data-contour="{{ $post->slug }}" data-contour-levels="-0.9 -0.3 0.3 0.9" data-contour-period="140" aria-hidden="true"></canvas>
                </div>
            </section>
        @endif

        <section class="scene reading-room" data-palette="paper">
            <x-storefront.reading-body :markdown="$post->body">
                <div class="reading-close">
                    <a href="{{ route('storefront.blog.index') }}" class="text-link">Journal index</a>
                    <a href="{{ route('storefront.services.index') }}" class="text-link">View services</a>
                </div>
            </x-storefront.reading-body>
        </section>
    </article>

    @if ($related->isNotEmpty())
        <section class="scene journal-home" data-palette="paper" aria-labelledby="related-heading">
            <div class="container-page">
                <p class="eyebrow">Journal</p>
                <h2 id="related-heading" class="chapter-title">Further reading</h2>
                <div class="journal-index">
                    @foreach ($related as $item)
                        <x-storefront.post-card :post="$item" heading-level="h3" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
