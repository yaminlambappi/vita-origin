@props(['title', 'eyebrow', 'lead', 'project' => false])
<section class="correspondence-room" data-palette="ink" aria-labelledby="correspondence-title">
    <div class="container-page correspondence-grid">
        <header class="correspondence-intro">
            <div class="correspondence-copy">
                <p class="eyebrow">{{ $eyebrow }}</p>
                <h1 id="correspondence-title">{{ $title }}</h1>
                <p class="correspondence-lead">{{ $lead }}</p>
            </div>
            @unless ($project && session('status'))
                <a class="write-slide" href="#name" data-write-slide>
                    <span class="write-slide-thumb" aria-hidden="true">→</span>
                    <span>{{ $project ? 'Begin your brief' : 'Write a message' }}</span>
                </a>
            @endunless
            <div class="correspondence-study">
                <x-storefront.thread-study :form="$project ? 'knot' : 'signal'" :cycle="$project" :data-thread-progress="$project ? null : '#studio-message'" />
            </div>
        </header>
        <div class="correspondence-sheet">{{ $slot }}</div>
        @isset($aside)<div class="correspondence-resources">{{ $aside }}</div>@endisset
    </div>
</section>
