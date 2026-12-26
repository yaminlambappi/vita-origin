<header class="mast mast--quencher" data-mast>
    <div class="container-page mast-inner mast-inner--quencher">
        <nav id="navigation" class="mast-nav-left" aria-label="Main" data-capsule-nav>
            @if(!empty($studio?->page_sections['primary_links']) && is_array($studio->page_sections['primary_links']))
                @foreach($studio->page_sections['primary_links'] as $navLink)
                    @if(!empty($navLink['title']) && !empty($navLink['url']) && strtolower(trim($navLink['title'])) !== 'contact')
                        <a href="{{ url($navLink['url']) }}" @if(request()->is(ltrim($navLink['url'], '/') ?: '/')) aria-current="page" @endif>{{ $navLink['title'] }}</a>
                    @endif
                @endforeach
                <a href="{{ route('storefront.dealership.index') }}" @if(request()->is('dealership','start')) aria-current="page" @endif>Dealership</a>
                <a class="mast-contact-mobile" href="{{ route('storefront.orders.track') }}" @if(request()->is('track-order*')) aria-current="page" @endif>Track Order</a>
                <a class="mast-contact-mobile" href="{{ route('storefront.contact') }}" @if(request()->is('contact')) aria-current="page" @endif>Contact</a>
            @else
                <a href="{{ url('/') }}" @if(request()->is('/')) aria-current="page" @endif>Home</a>
                @if($hasPublishedServices)<a href="{{ route('storefront.products.index') }}" @if(request()->is('products','products/*')) aria-current="page" @endif>Products</a>@endif
                @if(in_array('about', $publishedPages,true))<a href="{{ url('/about') }}" @if(request()->is('about','pages/about')) aria-current="page" @endif>About us</a>@endif
                <a href="{{ route('storefront.dealership.index') }}" @if(request()->is('dealership','start')) aria-current="page" @endif>Dealership</a>
                <a class="mast-contact-mobile" href="{{ route('storefront.orders.track') }}" @if(request()->is('track-order*')) aria-current="page" @endif>Track Order</a>
                <a class="mast-contact-mobile" href="{{ route('storefront.contact') }}" @if(request()->is('contact')) aria-current="page" @endif>Contact</a>
            @endif
        </nav>

        <a class="wordmark wordmark--stacked" href="{{ route('storefront.home') }}">
            <img src="{{ $logoUrl ?? asset('img/logo.svg') }}" alt="" width="28" height="34">
            <span class="wordmark-stack">
                <span class="wordmark-top">Vita</span>
                <span class="wordmark-bottom">{{ $store->brand_name }}</span>
            </span>
        </a>

        <div class="tools tools--quencher">
            <button data-motion aria-label="Pause motion" hidden></button>
            <a class="mast-tool-link mast-contact-desktop" href="{{ route('storefront.orders.track') }}" @if(request()->is('track-order*')) aria-current="page" @endif>Track Order</a>
            <a class="mast-tool-link mast-contact-desktop" href="{{ route('storefront.contact') }}" @if(request()->is('contact')) aria-current="page" @endif>Contact</a>
            @auth
                @if(($activePartner ?? null) && in_array($activePartner->partner_type, ['dealer', 'distributor'], true))
                    <a class="mast-tool-link" href="{{ route('storefront.dealer.dashboard') }}">Dealer Portal</a>
                @else
                    <a class="mast-tool-link" href="{{ route('storefront.account.index') }}" @if(request()->is('account*')) aria-current="page" @endif>Account</a>
                @endif
            @else
                <a class="mast-tool-link" href="{{ route('login') }}">Login</a>
            @endauth
            <a class="quencher-cart-pill" href="{{ route('storefront.cart') }}" data-cart-drawer-toggle aria-label="Shopping cart ({{ $cartItemCount ?? 0 }} items)">
                <span>CART</span>
                <span class="quencher-cart-badge" data-cart-count>{{ $cartItemCount ?? 0 }}</span>
            </a>
            <a class="sr-only" data-partner href="{{ route('storefront.inquiry') }}">Become a distributor</a>
            <button class="circle menu" aria-label="Menu" aria-expanded="false" aria-controls="navigation" hidden><x-storefront.liquid-icon name="menu"/></button>
        </div>
    </div>
</header>
