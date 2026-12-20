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
        <a class="access-brand" href="{{ url('/') }}"><img src="{{ asset('img/logo.svg') }}" alt="" width="36" height="36">{{ config('app.name') }}</a>
        <a class="access-back" href="{{ url('/') }}">View storefront</a>
    </header>
    <main class="access-layout">
        <div class="access-art" aria-hidden="true">
            <img src="{{ asset('img/threads/knot-ink.svg') }}" alt="" width="1200" height="1200">
        </div>
        <div class="access-form">
            <p class="access-kicker">Studio administration</p>
            @yield('content')
        </div>
    </main>
</body>
</html>
