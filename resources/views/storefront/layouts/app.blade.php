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
    <aside id="vita-cart-drawer" data-cart-drawer hidden aria-label="Quick shopping cart" style="position:fixed;inset:0 0 0 auto;width:min(420px,92vw);z-index:90;background:rgba(6,20,35,.96);backdrop-filter:blur(18px);border-left:1px solid rgba(157,225,255,.22);padding:1.5rem;color:#e8f7ff;overflow-y:auto;box-shadow:-16px 0 48px rgba(0,0,0,.45)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;padding-bottom:.75rem;border-bottom:1px solid rgba(157,225,255,.15)">
            <div>
                <p class="eyebrow" style="margin:0">Vita-Origin Direct</p>
                <h2 style="margin:.2rem 0 0;font-size:1.25rem">Your Shopping Cart ({{ $cartItemCount ?? 0 }})</h2>
            </div>
            <button type="button" class="circle" data-cart-drawer-close aria-label="Close cart drawer">✕</button>
        </div>
        @if(!empty($rawCartItems))
            <ul style="list-style:none;padding:0;margin:0 0 1.25rem;display:grid;gap:.75rem">
                @foreach($rawCartItems as $cKey => $cRow)
                    <li style="padding:.75rem;border-radius:14px;background:rgba(255,255,255,.05);border:1px solid rgba(157,225,255,.12);display:flex;justify-content:space-between;align-items:center;gap:.75rem">
                        <div>
                            <strong style="display:block;font-size:.95rem">{{ $cRow['item_name'] ?? ('Item #' . ($cRow['item_id'] ?? '')) }}</strong>
                            <small style="color:rgba(232,247,255,.72)">{{ strtoupper($cRow['pack_unit'] ?? 'bottle') }} ({{ $cRow['variant_code'] ?? '500ml' }}) · Qty: {{ (int) ($cRow['pack_qty'] ?? 1) }}</small>
                        </div>
                        <form method="POST" action="{{ route('storefront.cart.remove') }}">
                            @csrf
                            <input type="hidden" name="cart_key" value="{{ $cKey }}">
                            <button type="submit" class="pill pill-ghost" style="padding:.25rem .6rem;font-size:.75rem">Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <div style="display:grid;gap:.6rem">
                <a href="{{ route('storefront.cart') }}" class="pill" style="justify-content:center">View Full Cart &amp; Checkout <x-storefront.liquid-icon name="next"/></a>
            </div>
        @else
            <p style="color:rgba(232,247,255,.75);margin-bottom:1.25rem">Your beverage cart is currently empty. Select bottle sizes or case packs from our catalogue.</p>
            <a href="{{ route('storefront.products.index') }}" class="pill" style="justify-content:center">Browse Products <x-storefront.liquid-icon name="next"/></a>
        @endif
    </aside>
    @include('storefront.partials.footer')
</body>
</html>
