@props(['name', 'stroke' => 1.6])
@php
    // Semantic storefront names → Font Awesome Pro solid icon names.
    $icons = [
        'arrow-right' => 'arrow-right',
        'arrow-left' => 'arrow-left',
        'arrow-up-right' => 'arrow-up-right',
        'check' => 'check',
        'check-circle' => 'circle-check',
        'chevron-down' => 'chevron-down',
        'chevron-right' => 'chevron-right',
        'search' => 'magnifying-glass',
        'x' => 'xmark',
        'menu' => 'bars',
        'bolt' => 'bolt',
        'lock' => 'lock',
        'document' => 'file-lines',
        'refresh' => 'arrows-rotate',
        'filter' => 'filter',
        'download' => 'download',
        'key' => 'key',
        'eye' => 'eye',
        'book' => 'book',
        'chat' => 'comments',
        'mail' => 'envelope',
        'shield' => 'shield',
        'grid' => 'grid-2',
        'clock' => 'clock',
        'plus' => 'plus',
        'sparkles' => 'sparkles',
        'user' => 'user',
        'layers' => 'layer-group',
        'code' => 'code',
        'cube' => 'cube',
        'alert' => 'circle-exclamation',
        'info' => 'circle-info',
        'tag' => 'tag',
        'calendar' => 'calendar',
        'copy' => 'copy',
    ];
    $icon = $icons[$name] ?? 'cube';
@endphp
<span {{ $attributes->class(['storefront-icon inline-flex h-5 w-5 shrink-0 items-center justify-center leading-none']) }} aria-hidden="true">
    <i class="fa-solid fa-{{ $icon }} fa-fw"></i>
</span>
