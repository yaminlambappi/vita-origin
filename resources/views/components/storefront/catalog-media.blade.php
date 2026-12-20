@props(['item', 'label' => 'Video', 'controls' => true])

@php($url = \App\Support\CatalogMedia::url($item))
@if (\App\Support\CatalogMedia::isVideo($item))
    <video {{ $attributes }} playsinline @if ($controls) controls preload="none" aria-label="{{ $item['description'] ?: $label }}" @else muted preload="metadata" aria-hidden="true" @endif>
        <source src="{{ $url }}" type="{{ $item['type'] }}">
        @if ($controls)<a href="{{ $url }}">Open video</a>@endif
    </video>
@else
    <img {{ $attributes }} src="{{ $url }}" alt="{{ $item['description'] ?: ($controls ? $label : '') }}" loading="lazy" decoding="async">
@endif
