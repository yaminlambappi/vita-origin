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
    @include('storefront.partials.footer')
</body>
</html>
