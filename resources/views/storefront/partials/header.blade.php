<header class="mast" data-mast>
    <div class="container-page mast-inner">
        <a class="wordmark" href="{{ route('storefront.home') }}">
            <img src="{{ $logoUrl ?? asset('img/logo.svg') }}" alt="" width="38" height="46">
            <span>{{ $store->brand_name }}</span>
        </a>
        <nav id="navigation" aria-label="Main" data-capsule-nav>
            <a href="{{ url('/') }}" @if(request()->is('/')) aria-current="page" @endif>Home</a>
            @if($hasPublishedServices)<a href="{{ route('storefront.products.index') }}" @if(request()->is('products','products/*')) aria-current="page" @endif>Products</a>@endif
            @if(in_array('about', $publishedPages,true))<a href="{{ url('/about') }}" @if(request()->is('about','pages/about')) aria-current="page" @endif>About us</a>@endif
            @if($hasPublishedFaqs)<a href="{{ route('storefront.faq') }}" @if(request()->is('faq')) aria-current="page" @endif>FAQ</a>@endif
            <a href="{{ route('storefront.contact') }}" @if(request()->is('contact')) aria-current="page" @endif>Contact</a>
        </nav>
        <div class="tools">
            <button data-motion aria-label="Pause motion" hidden></button>
            <a class="pill partner" data-partner href="{{ route('storefront.inquiry') }}" @if(request()->is('start','inquiry','distributors')) aria-current="page" @endif>
                <span>Become a distributor</span>
                <x-storefront.liquid-icon name="out"/>
            </a>
            <button class="circle menu" aria-label="Menu" aria-expanded="false" aria-controls="navigation" hidden><x-storefront.liquid-icon name="menu"/></button>
        </div>
    </div>
</header>
