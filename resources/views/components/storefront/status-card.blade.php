@props(['heading', 'body' => null, 'icon' => 'check-circle', 'tone' => 'brand', 'kicker' => 'Studio'])
<div class="container-page status-spread section">
    <x-storefront.line-print mode="signal" :seed="$heading" dark />
    <div>
        <p class="eyebrow">{{ $kicker }}</p>
        <h1 class="inner-title">{{ $heading }}</h1>
        @if ($body)<p class="lead mt-4 max-w-prose">{{ $body }}</p>@endif
        {{ $slot }}
    </div>
</div>
