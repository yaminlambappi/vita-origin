<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#e4f6ff">
    @include('storefront.partials.seo', ['seo' => $seo ?? \App\Support\Seo::make()])
    <link rel="icon" href="{{ $logoUrl ?? asset('img/logo.svg') }}">
    @vite(['resources/css/liquid.css', 'resources/js/liquid/index.js'])
    @unless ($private ?? false)
        @include('storefront.partials.analytics')
    @endunless
    @stack('head')
</head>
<body style="--splash:url('{{ asset('liquid/splash.webp') }}');--sport:url('{{ asset('liquid/sport.webp') }}');--citrus:url('{{ asset('liquid/citrus.webp') }}')" class="page-{{ trim($__env->yieldContent('room', 'inner')) }}" id="top">
    <a href="#main" class="skip-link">Skip to content</a>
    @include('storefront.partials.announcement')
    @include('storefront.partials.header')
    <main id="main">
        @if (session('error'))<div class="notice-error" role="alert">{{ session('error') }}</div>@endif
        @yield('content')
    </main>
    <div class="quencher-drawer-backdrop" data-cart-drawer-backdrop hidden aria-hidden="true"></div>
    <aside id="vita-cart-drawer" class="quencher-cart-drawer" data-cart-drawer hidden aria-label="Quick shopping cart">
        <div class="quencher-drawer-head">
            <div>
                <p class="eyebrow" style="margin:0">Vita-Origin Direct</p>
                <h2 class="quencher-drawer-title">Shopping Cart (<span data-drawer-count>{{ $cartItemCount ?? 0 }}</span>)</h2>
            </div>
            <button type="button" class="circle" data-cart-drawer-close aria-label="Close cart drawer">✕</button>
        </div>
        <div data-drawer-body>
            @if(!empty($rawCartItems))
                <ul class="quencher-drawer-list" data-drawer-list>
                    @foreach($rawCartItems as $cKey => $cRow)
                        @php
                            $dFam = in_array($cRow['product_family'] ?? '', ['water', 'electrolyte', 'juice'], true) ? $cRow['product_family'] : 'water';
                            $dQty = max(1, (int) ($cRow['pack_qty'] ?? 1));
                            $dLineTotal = (float) ($cRow['line_total'] ?? 0);
                        @endphp
                        <li class="quencher-drawer-item" data-drawer-item="{{ $cKey }}">
                            <img src="{{ asset('liquid/'.$dFam.'.webp') }}" alt="" width="34" height="50" class="commerce-thumb">
                            <div class="quencher-drawer-item-info">
                                <strong>{{ $cRow['item_name'] ?? ('Item #' . ($cRow['item_id'] ?? '')) }}</strong>
                                <small>{{ strtoupper($cRow['pack_unit'] ?? 'bottle') }} ({{ $cRow['variant_code'] ?? '500ml' }})</small>
                                @if($dLineTotal > 0)
                                    <span class="mono quencher-drawer-item-price">BDT {{ number_format($dLineTotal, 2) }}</span>
                                @endif
                            </div>
                            <div class="quencher-drawer-item-controls">
                                <div class="qty-stepper qty-stepper--sm">
                                    <button type="button" class="qty-stepper-btn" data-drawer-qty-step="-1" data-cart-key="{{ $cKey }}" aria-label="Decrease quantity">−</button>
                                    <span class="qty-stepper-val" data-drawer-item-qty>{{ $dQty }}</span>
                                    <button type="button" class="qty-stepper-btn" data-drawer-qty-step="1" data-cart-key="{{ $cKey }}" aria-label="Increase quantity">+</button>
                                </div>
                                <form method="POST" action="{{ route('storefront.cart.remove') }}" data-drawer-remove-form>
                                    @csrf
                                    <input type="hidden" name="cart_key" value="{{ $cKey }}">
                                    <button type="submit" class="cart-remove-link" aria-label="Remove item">Remove</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="quencher-drawer-foot" data-drawer-foot>
                    @if(($cartSubtotal ?? 0) > 0)
                        <div class="quencher-drawer-subtotal">
                            <span>Subtotal</span>
                            <strong class="mono" data-drawer-subtotal>BDT {{ number_format($cartSubtotal, 2) }}</strong>
                        </div>
                    @endif
                    <a href="{{ route('storefront.checkout') }}" class="pill" style="justify-content:center;width:100%">Proceed to Checkout <x-storefront.liquid-icon name="next"/></a>
                    <a href="{{ route('storefront.cart') }}" class="pill pill-ghost" style="justify-content:center;width:100%">View Shopping Cart</a>
                </div>
            @else
                <div class="quencher-drawer-empty" data-drawer-empty>
                    <p style="color:#374151;margin-bottom:1.25rem">Your beverage cart is currently empty. Select bottle sizes or case packs from our catalogue.</p>
                    <a href="{{ route('storefront.products.index') }}" class="pill" style="justify-content:center;width:100%">Browse Products <x-storefront.liquid-icon name="next"/></a>
                </div>
            @endif
        </div>
    </aside>
    @include('storefront.partials.footer')
</body>
</html>
