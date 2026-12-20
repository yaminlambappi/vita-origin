@php
    $siteName = $store->brand_name ?? config('app.name');
    $documentTitle = $seo->title ? $seo->title . ' ' . $seoDefaults->title_separator . ' ' . $siteName : $seoDefaults->default_title;
    $socialTitle = $seo->title ?: $seoDefaults->default_title;
    $description = $seo->description ?: $seoDefaults->default_description;
    $canonical = $seo->canonical ?: url()->current();
    $image = $seo->image ?: ($seoDefaults->og_image_path ? Storage::disk('public')->url($seoDefaults->og_image_path) : null);
    $ogType = match ($seo->type) {
        'article' => 'article',
        'product' => 'product',
        'profile' => 'profile',
        default => 'website',
    };
@endphp
<title>{{ $documentTitle }}</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit($description, 300) }}">
<link rel="canonical" href="{{ $canonical }}">
<meta name="robots" content="{{ $seo->noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $ogType }}">
<meta property="og:title" content="{{ $socialTitle }}">
<meta property="og:description" content="{{ \Illuminate\Support\Str::limit($description, 300) }}">
<meta property="og:url" content="{{ $canonical }}">
@if ($image)
    <meta property="og:image" content="{{ $image }}">
@endif
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $socialTitle }}">
<meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit($description, 300) }}">
@if ($image)
    <meta name="twitter:image" content="{{ $image }}">
@endif
@if ($seoDefaults->twitter_handle)
    <meta name="twitter:site" content="{{ '@' . $seoDefaults->twitter_handle }}">
@endif
@if ($seoDefaults->google_site_verification)
    <meta name="google-site-verification" content="{{ $seoDefaults->google_site_verification }}">
@endif
@if ($seoDefaults->bing_site_verification)
    <meta name="msvalidate.01" content="{{ $seoDefaults->bing_site_verification }}">
@endif
@foreach ($seo->schema as $document)
    <script type="application/ld+json">{!! json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
