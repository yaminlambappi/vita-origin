<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ \App\Settings\GeneralSettings::faviconUrl() }}">
    @vite(['resources/css/storefront.css', 'resources/css/culture.css', 'resources/js/storefront.js'])
</head>
<body>
    <header class="container-page access-header">
        <a href="{{ url('/') }}" class="wordmark"><img src="{{ asset('img/logo.svg') }}" alt="" width="36" height="36">{{ config('app.name') }}</a>
        <span class="register-scale" aria-hidden="true"></span>
    </header>
    <main class="container-page error-page">
        <div class="status-spread">
            <div>
                <p class="caption">Status</p>
                <p class="error-code">@yield('code')</p>
                <x-storefront.line-print mode="signal" :seed="trim($__env->yieldContent('code'))" />
            </div>
            <div>
                <h1 class="inner-title">@yield('heading', trim($__env->yieldContent('title')))</h1>
                @if (trim($__env->yieldContent('message')) !== trim($__env->yieldContent('title')))
                    <p class="lead mt-4">@yield('message')</p>
                @endif
                <div class="hero-actions">
                    <a href="{{ url('/') }}" class="btn-primary">Go to the homepage</a>
                    <a href="{{ url('/contact') }}" class="text-link">Contact us</a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
