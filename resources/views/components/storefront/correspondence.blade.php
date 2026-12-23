@props(['title','eyebrow','lead','project'=>false])
<section class="correspondence-room" aria-labelledby="correspondence-title">
    <div class="container-page correspondence-grid">
        <header class="correspondence-intro">
            <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> {{ $eyebrow }}</p>
            <h1 id="correspondence-title">{{ $title }}</h1>
            <p class="correspondence-lead">{{ $lead }}</p>
            @if($project)
                <a class="text-link" href="{{ route('storefront.contact') }}">General enquiries</a>
            @else
                <a class="text-link" href="{{ route('storefront.inquiry') }}">Become a distributor</a>
            @endif
            @if(app()->environment('local','testing'))
                <img class="desk-art" src="{{ asset('liquid/'.($project ? 'delivery' : 'filling').'.webp') }}" width="960" height="640" alt="">
            @endif
        </header>
        <div class="correspondence-sheet">{{ $slot }}</div>
        @isset($aside)<div class="correspondence-resources">{{ $aside }}</div>@endisset
    </div>
</section>
