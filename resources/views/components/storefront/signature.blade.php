@props(['text' => '', 'caption' => true])
@php
    $bytes = array_values(unpack('C*', (string) $text) ?: []);
    $shown = array_slice($bytes, 0, 120);
    $width = max(1, count($shown)) * 4;
@endphp
<figure {{ $attributes->class('signature') }} aria-hidden="true">
    <svg viewBox="0 0 {{ $width }} 24" preserveAspectRatio="none" focusable="false">
        @foreach ($shown as $i => $byte)
            @php($h = round(2 + max(0, min(95, $byte - 32)) / 95 * 22, 2))
            <rect x="{{ $i * 4 }}" y="{{ 24 - $h }}" width="1.4" height="{{ $h }}" style="--i: {{ $i }}" />
        @endforeach
    </svg>
    @if ($caption)
        <figcaption>UTF-8 &middot; {{ count($bytes) }} bytes</figcaption>
    @endif
</figure>
