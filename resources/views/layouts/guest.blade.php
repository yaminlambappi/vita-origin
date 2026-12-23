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
    <header class="access-header">
        <a class="access-brand" href="{{ url('/') }}"><img src="{{ \App\Settings\GeneralSettings::faviconUrl() }}" alt="" width="36" height="36">{{ config('app.name') }}</a>
        <a class="access-back" href="{{ url('/') }}">View storefront</a>
    </header>
    <main class="access-layout">
        <div class="access-art" style="--splash:url('{{ asset('liquid/splash.webp') }}')" aria-hidden="true">
            @if(app()->environment('local','testing'))
                <img src="{{ asset('liquid/water.webp') }}" alt="">
            @endif
        </div>
        <div class="access-form">
            <p class="access-kicker">Operations</p>
            @yield('content')
        </div>
    </main>
</body>
</html>
