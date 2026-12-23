<footer class="shore">
    <div class="container-page">
        <a class="wordmark" href="#top"><img src="{{ asset('img/logo.svg') }}" alt="" width="38" height="46">{{ $store->brand_name }}</a>
        <nav aria-label="Footer">
            @if ($hasPublishedServices)<a href="{{ route('storefront.products.index') }}">All products</a>@endif
            @if ($hasPublishedOffers)<a href="{{ route('storefront.offers.index') }}">Partnerships</a>@endif
            @if ($navHasPosts)<a href="{{ route('storefront.blog.index') }}">Journal</a>@endif
            @if ($hasPublishedFaqs)<a href="{{ route('storefront.faq') }}">FAQ</a>@endif
            <a href="{{ route('storefront.contact') }}">Contact</a>
            <a href="{{ route('storefront.inquiry') }}">Distributor enquiry</a>
        </nav>
        @if ($integrations->newsletter_enabled)
            <details id="newsletter" @if(session('newsletter_status') || old('source') === 'footer') open @endif>
                <summary>Newsletter</summary>
                @include('storefront.partials.newsletter-form',['source'=>'footer','compact'=>true,'hideHeading'=>true])
            </details>
        @endif
        <div class="legal"><span>© {{ date('Y') }} {{ $store->brand_name }}</span>
            @foreach(collect($footerPages)->flatten(1)->unique('url') as $link)<a href="{{ $link['url'] }}">{{ $link['title'] }}</a>@endforeach
            @foreach($store->social_links ?? [] as $network => $url)
                @if(is_string($url) && str_starts_with($url, 'https://'))<a href="{{ $url }}">{{ Str::headline($network) }}</a>@endif
            @endforeach
        </div>
    </div>
</footer>
