<footer class="shore">
    <div class="shore-crest" aria-hidden="true">
        <svg viewBox="0 0 1440 110" preserveAspectRatio="none" focusable="false">
            <path d="M0,48 C280,115 520,-10 840,52 C1100,102 1290,24 1440,44 L1440,110 L0,110 Z" fill="currentColor"/>
        </svg>
    </div>
    <div class="container-page">
        <div class="shore-horizon">
            <div class="shore-closing-copy">
                <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> {{ $store->brand_name }} · Pure Refreshment</p>
                <h2 class="shore-headline">Every drop crafted for <em>vitality.</em></h2>
                <p class="shore-lead">Explore our packaged drinking water, electrolyte drinks, and fruit juices — or connect with our commercial team to bring {{ $store->brand_name }} to your market.</p>
            </div>
            <div class="shore-closing-actions">
                @if ($hasPublishedServices)
                    <a class="pill shore-pill-primary" href="{{ route('storefront.products.index') }}">Explore products <x-storefront.liquid-icon name="next"/></a>
                @endif
                <a class="pill shore-pill-secondary" href="{{ route('storefront.inquiry') }}">Become a distributor <x-storefront.liquid-icon name="out"/></a>
            </div>
        </div>

        <div class="shore-deck">
            <div class="shore-brand">
                <a class="wordmark" href="#top"><img src="{{ asset('img/logo.svg') }}" alt="" width="38" height="46">{{ $store->brand_name }}</a>
                <p class="shore-tagline">{{ $store->tagline ?: 'Packaged drinking water, electrolyte drinks, and fruit juice.' }}</p>
            </div>
            <nav aria-label="Footer">
                @if ($hasPublishedServices)<a href="{{ route('storefront.products.index') }}">All products</a>@endif
                @if (in_array('about', $publishedPages, true))<a href="{{ url('/about') }}">About us</a>@endif
                @if ($hasPublishedOffers)<a href="{{ route('storefront.offers.index') }}">Partnerships</a>@endif
                @if ($navHasPosts)<a href="{{ route('storefront.blog.index') }}">Journal</a>@endif
                @if ($hasPublishedFaqs)<a href="{{ route('storefront.faq') }}">FAQ</a>@endif
                <a href="{{ route('storefront.contact') }}">Contact</a>
                <a href="{{ route('storefront.inquiry') }}">Distributor enquiry</a>
            </nav>
        </div>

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
