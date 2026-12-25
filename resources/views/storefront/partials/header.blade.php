<header class="mast" data-mast>
    <div class="container-page mast-inner">
        <a class="wordmark" href="{{ route('storefront.home') }}">
            <img src="{{ $logoUrl ?? asset('img/logo.svg') }}" alt="" width="38" height="46">
            <span>{{ $store->brand_name }}</span>
        </a>
        <nav id="navigation" aria-label="Main" data-capsule-nav>
            @if(!empty($studio?->page_sections['primary_links']) && is_array($studio->page_sections['primary_links']))
                @foreach($studio->page_sections['primary_links'] as $navLink)
                    @if(!empty($navLink['title']) && !empty($navLink['url']))
                        <a href="{{ url($navLink['url']) }}" @if(request()->is(ltrim($navLink['url'], '/') ?: '/')) aria-current="page" @endif>{{ $navLink['title'] }}</a>
                    @endif
                @endforeach
            @else
                <a href="{{ url('/') }}" @if(request()->is('/')) aria-current="page" @endif>Home</a>
                @if($hasPublishedServices)<a href="{{ route('storefront.products.index') }}" @if(request()->is('products','products/*')) aria-current="page" @endif>Products</a>@endif
                @if(in_array('about', $publishedPages,true))<a href="{{ url('/about') }}" @if(request()->is('about','pages/about')) aria-current="page" @endif>About us</a>@endif
                <a href="{{ route('storefront.inquiry') }}" @if(request()->is('start','dealership')) aria-current="page" @endif>Dealership</a>
                <a href="{{ route('storefront.orders.track') }}" @if(request()->is('track-order','track-order/*')) aria-current="page" @endif>Track Order</a>
                @if($hasPublishedFaqs)<a href="{{ route('storefront.faq') }}" @if(request()->is('faq')) aria-current="page" @endif>FAQ</a>@endif
                <a href="{{ route('storefront.contact') }}" @if(request()->is('contact')) aria-current="page" @endif>Contact</a>
            @endif
        </nav>
        <div class="tools">
            <button data-motion aria-label="Pause motion" hidden></button>
            <a class="pill pill-ghost" href="{{ route('storefront.cart') }}" data-cart-drawer-toggle aria-label="Shopping cart ({{ $cartItemCount ?? 0 }} items)" style="padding-inline:.85rem;gap:.45rem">
                <x-storefront.liquid-icon name="spark"/>
                <span>Cart</span>
                <span class="cart-badge" data-cart-count style="display:inline-flex;align-items:center;justify-content:center;min-width:1.35rem;height:1.35rem;padding:0 .35rem;border-radius:999px;background:rgba(157,225,255,.22);font-size:.75rem;font-weight:700">{{ $cartItemCount ?? 0 }}</span>
            </a>
            @auth
                @if(($activePartner ?? null) && in_array($activePartner->partner_type, ['dealer', 'distributor'], true))
                    <a class="pill pill-ghost" href="{{ route('storefront.dealer.dashboard') }}" style="padding-inline:.85rem">Dealer Portal</a>
                @else
                    <a class="pill pill-ghost" href="{{ route('storefront.account.index') }}" style="padding-inline:.85rem">Account</a>
                @endif
            @else
                <a class="pill pill-ghost" href="{{ route('login') }}" style="padding-inline:.85rem">Sign in</a>
            @endauth
            <a class="pill partner" data-partner href="{{ route('storefront.inquiry') }}" @if(request()->is('start','inquiry','distributors')) aria-current="page" @endif>
                <span>Become a distributor</span>
                <x-storefront.liquid-icon name="out"/>
            </a>
            <button class="circle menu" aria-label="Menu" aria-expanded="false" aria-controls="navigation" hidden><x-storefront.liquid-icon name="menu"/></button>
        </div>
    </div>
</header>
