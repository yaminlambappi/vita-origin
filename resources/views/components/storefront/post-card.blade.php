@props(['post', 'headingLevel' => 'h2'])
<article {{ $attributes->class('journal-entry') }}>
    <p class="journal-meta">
        @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j M Y') }}</time>@endif
        <span>{{ $post->readingMinutes() }} min read</span>
    </p>
    <div class="journal-body">
        <{{ $headingLevel }}><a href="{{ $post->url() }}">{{ $post->title }}</a></{{ $headingLevel }}>
        @if ($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
    </div>
    <div class="journal-plate" aria-hidden="true">
        @if ($cover = $post->coverUrl())
            <img src="{{ $cover }}" loading="lazy" alt="{{ $post->title }}" width="320" height="200">
        @else
            <canvas data-contour="{{ $post->slug }}" data-contour-levels="-0.8 -0.2 0.4 1" data-contour-period="90"></canvas>
        @endif
    </div>
</article>
