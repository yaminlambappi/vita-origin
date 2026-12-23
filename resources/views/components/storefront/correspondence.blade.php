@props(['title','eyebrow','lead','project'=>false])
<section class="correspondence-room" data-family="{{ $project ? 'electrolyte' : 'water' }}" aria-labelledby="correspondence-title">
    <div class="swell" aria-hidden="true"></div>
    <div class="container-page correspondence-grid">
        <header class="correspondence-intro">
            <p class="eyebrow"><x-storefront.liquid-icon :name="$project ? 'truck' : 'waves'"/> {{ $eyebrow }}</p>
            <h1 id="correspondence-title">{{ $title }}</h1>
            <p class="correspondence-lead">{{ $lead }}</p>

            <div class="correspondence-pathways" role="navigation" aria-label="Enquiry pathways">
                <a href="{{ route('storefront.contact') }}" class="pathway-card {{ ! $project ? 'is-active' : '' }}">
                    <span class="pathway-icon"><x-storefront.liquid-icon name="waves"/></span>
                    <div>
                        <strong>General Business Enquiries</strong>
                        <span>Product questions, batch verification &amp; customer support</span>
                    </div>
                </a>
                <a href="{{ route('storefront.inquiry') }}" class="pathway-card {{ $project ? 'is-active' : '' }}">
                    <span class="pathway-icon"><x-storefront.liquid-icon name="truck"/></span>
                    <div>
                        <strong>Distributor &amp; Wholesale Applications</strong>
                        <span>Regional distribution, retail chains &amp; commercial partnerships</span>
                    </div>
                </a>
            </div>

            @if(app()->environment('local','testing'))
                <div class="correspondence-art-card">
                    <img class="desk-art" src="{{ asset('liquid/'.($project ? 'delivery' : 'filling').'.webp') }}" width="960" height="640" alt="">
                </div>
            @endif
        </header>
        <div class="correspondence-sheet">{{ $slot }}</div>
        @isset($aside)<div class="correspondence-resources">{{ $aside }}</div>@endisset
    </div>
</section>
