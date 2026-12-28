<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ \App\Settings\GeneralSettings::faviconUrl() }}">
    @include('partials.fontawesome')
    @vite('resources/css/access.css')

</head>
<body class="studio-access">
    <span class="access-bg-word" aria-hidden="true">PURE ORIGIN</span>
    <header class="access-header">
        <a class="access-back" href="{{ url('/products') }}">Products</a>
        <a class="access-brand" href="{{ url('/') }}">
            <img src="{{ \App\Settings\GeneralSettings::faviconUrl() }}" alt="" width="28" height="28">
            <span class="access-brand-stack">
                <strong>{{ config('app.name') }}</strong>
            </span>
        </a>
        <a class="access-back access-pill" href="{{ url('/') }}">Storefront</a>
    </header>
    <main class="access-layout">
        <div class="access-art" aria-hidden="true">
            <div class="access-trio">
                <img src="{{ \App\Services\Content\HomeHeroImages::url('water') }}" alt="">
                <img src="{{ \App\Services\Content\HomeHeroImages::url('electrolyte') }}" alt="">
                <img src="{{ \App\Services\Content\HomeHeroImages::url('juice') }}" alt="">
            </div>
            <span class="access-floor-shadow"></span>
        </div>
        <div class="access-form">
            <p class="access-kicker">Vita-Origin Account &amp; Portal</p>
            @yield('content')
        </div>
    </main>
</body>
</html>
