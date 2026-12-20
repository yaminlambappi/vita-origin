<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" style="--storefront-transition-logo: url('{{ $transitionLogoUrl }}')">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('resources/fonts/inter-regular.woff2') }}" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('resources/fonts/inter-semibold.woff2') }}" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('resources/fonts/archivo-black.woff2') }}" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('resources/fonts/instrument-serif-regular.woff2') }}" crossorigin>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#171b13">
    @include('storefront.partials.seo', ['seo' => $seo ?? \App\Support\Seo::make()])
    <link rel="icon" href="{{ \App\Settings\GeneralSettings::faviconUrl() }}">
    @include('partials.fontawesome')
    @vite(['resources/css/storefront.css', 'resources/css/culture.css', 'resources/css/layout-fixes.css', 'resources/css/showcase.css', 'resources/css/reference-pages.css', 'resources/js/storefront.js'])

    @unless ($private ?? false)
        @include('storefront.partials.analytics')
    @endunless
    @stack('head')
</head>
@php($tone = trim($__env->yieldContent('tone', 'paper')))
<body class="flex min-h-full flex-col page-{{ trim($__env->yieldContent('room', 'studio')) }}" data-palette-default="paper">
    <a href="#main" class="skip-link">Skip to content</a>

    @include('storefront.partials.announcement')
    @include('storefront.partials.header', ['tone' => $tone])

    <main id="main" class="flex-1">
        @if (session('error'))
            <div class="container-page pt-6">
                <div class="notice-error" role="alert"><x-storefront.icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />{{ session('error') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    @include('storefront.partials.footer')
    @if (empty($preview) && empty($private) && $hasAssistantContent && \App\Support\StudioAssistant::enabled())
        @include('storefront.partials.assistant')
    @endif
</body>
</html>
