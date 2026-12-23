<header class="mast">
    <div class="container-page mast-inner">
        <a class="wordmark" href="{{ route('storefront.home') }}"><img src="{{ asset('img/logo.svg') }}" alt="" width="38" height="46">{{ $store->brand_name }}</a>
        <nav id="navigation" aria-label="Main">
            <a href="{{ url('/') }}" @if(request()->is('/')) aria-current="page" @endif>Home</a>
            @if($hasPublishedServices)<a href="{{ route('storefront.products.index') }}" @if(request()->is('products','products/*')) aria-current="page" @endif>Products</a>@endif
            @if(in_array('about', $publishedPages,true))<a href="{{ url('/about') }}" @if(request()->is('about')) aria-current="page" @endif>About us</a>@endif
            @if($hasPublishedFaqs)<a href="{{ route('storefront.faq') }}" @if(request()->is('faq')) aria-current="page" @endif>FAQ</a>@endif
            <a href="{{ route('storefront.contact') }}" @if(request()->is('contact')) aria-current="page" @endif>Contact</a>
            <a class="mobile-only" href="{{ route('storefront.inquiry') }}">Become a distributor</a>
        </nav>
        <div class="tools">
            <button class="circle motion" data-motion aria-label="Pause motion" hidden><x-storefront.liquid-icon name="pause"/><x-storefront.liquid-icon name="play"/></button>
            <a class="pill partner" data-partner href="{{ route('storefront.inquiry') }}">Become a distributor <x-storefront.liquid-icon name="out"/></a>
            <button class="circle menu" aria-label="Menu" aria-expanded="false" aria-controls="navigation" hidden><x-storefront.liquid-icon name="menu"/></button>
        </div>
    </div>
</header>
