@props(['category' => 'water'])
@php
    $key = match (true) {
        in_array($category, ['water', 'drinking-water'], true) => 'water',
        in_array($category, ['electrolyte', 'electrolyte-drink'], true) => 'electrolyte',
        in_array($category, ['juice', 'fruit-juice'], true) => 'juice',
        in_array($category, ['droplet', 'drop'], true) => 'droplet',
        in_array($category, ['crate', 'case'], true) => 'crate',
        in_array($category, ['pallet'], true) => 'pallet',
        in_array($category, ['tank', 'filling', 'production'], true) => 'tank',
        in_array($category, ['flask', 'lab', 'quality'], true) => 'flask',
        in_array($category, ['truck', 'delivery', 'distribution'], true) => 'truck',
        default => 'water',
    };
@endphp
{{-- Beverage isometric line art. Same stroke language as the former cube; aria-hidden decorative. --}}
<svg {{ $attributes->class('product-symbol') }} viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
    @switch($key)
        @case('water')
            {{-- Isometric water bottle --}}
            <path d="M18 10h12l2 4v3l-2 2v21l-6 3-6-3V19l-2-2v-3z" />
            <path d="M18 10l6-3 6 3M20 14h8M18 19l6 3 6-3M24 22v24" />
            <path d="M20 28c2 2 6 2 8 0" opacity=".7" />
            @break
        @case('electrolyte')
            {{-- Isometric sports bottle with grip rings --}}
            <path d="M20 8h8l1.5 3v2.5L28 16v24l-4 2-4-2V16l-1.5-2.5V11z" />
            <path d="M20 8l4-2 4 2M22 12h4M20 16l4 2 4-2" />
            <path d="M20 22h8M20 27h8M20 32h8" opacity=".75" />
            <path d="M24 16v26" />
            <circle cx="24" cy="6.5" r="1.4" />
            @break
        @case('juice')
            {{-- Isometric juice carton + fruit slice --}}
            <path d="M14 14h14l4 4v22l-7 3.5L14 40z" />
            <path d="M14 14l7-3.5 7 3.5M14 14l4 4M28 14l4 4M18 18v22M14 40l7 3.5 7-3.5" />
            <path d="M24 14v26" />
            <path d="M34 18c3.2 0 5.8 2.2 5.8 5s-2.6 5-5.8 5c-.8 0-1.5-.1-2.2-.4" />
            <path d="M34 20.5c1.6.4 2.8 1.6 2.8 2.5s-1.2 2.1-2.8 2.5" opacity=".7" />
            @break
        @case('droplet')
            <path d="M24 8c0 0-10 14-10 22a10 10 0 0 0 20 0c0-8-10-22-10-22z" />
            <path d="M18 28c2 4 10 4 12 0" opacity=".65" />
            @break
        @case('crate')
            <path d="M8 18l16-8 16 8v16l-16 8-16-8z" />
            <path d="M8 18l16 8 16-8M24 26v16M8 26l16 8 16-8" />
            <path d="M12 22l8-4M28 14l8 4" opacity=".7" />
            @break
        @case('pallet')
            <path d="M6 28h36v4H6z" />
            <path d="M8 32v6M16 32v6M24 32v6M32 32v6M40 32v6" />
            <path d="M10 18h28l2 10H8z" />
            <path d="M10 18l4-6h20l4 6" />
            @break
        @case('tank')
            <ellipse cx="24" cy="14" rx="12" ry="4" />
            <path d="M12 14v16c0 2.2 5.4 4 12 4s12-1.8 12-4V14" />
            <path d="M12 22c0 2.2 5.4 4 12 4s12-1.8 12-4" />
            <path d="M22 10V7h4v3M20 34v4h8v-4" />
            @break
        @case('flask')
            <path d="M20 8h8v10l8 14a8 8 0 0 1-7 12H19a8 8 0 0 1-7-12l8-14z" />
            <path d="M20 8h8M18 28h12" opacity=".7" />
            <path d="M16 34c2 2 14 2 16 0" opacity=".55" />
            @break
        @case('truck')
            <path d="M6 22h22v12H6z" />
            <path d="M28 26h8l4 4v4h-12z" />
            <circle cx="12" cy="36" r="3" />
            <circle cx="34" cy="36" r="3" />
            <path d="M6 22l4-6h14l4 6" />
            @break
    @endswitch
</svg>
