@props(['category'])
@php
    $key = match (true) {
        in_array($category, ['water', 'drinking-water'], true) => 'water',
        in_array($category, ['electrolyte', 'electrolyte-drink'], true) => 'electrolyte',
        in_array($category, ['juice', 'fruit-juice'], true) => 'juice',
        default => 'water',
    };
@endphp
{{-- Ruled-surface family art keyed to beverage categories (same stroke language). --}}
<svg class="specialism-art" viewBox="-125 -95 250 190" fill="none" stroke="currentColor" stroke-width=".75" aria-hidden="true">
    <defs>
        @switch($key)
            @case('water')
                <path id="section-{{ $category }}" d="M0-48c-14 18-22 32-22 48a22 22 0 0 0 44 0c0-16-8-30-22-48z" />
                @break
            @case('electrolyte')
                <path id="section-{{ $category }}" d="M-10-50h20l4 8v6l-3 4v70l-7 5-7-5V-32l-3-4v-6z" />
                @break
            @case('juice')
                <path id="section-{{ $category }}" d="M-28-40h40l12 12v70l-20 12-32-12z" />
                @break
        @endswitch
    </defs>
    @for ($i = 0; $i < 40; $i++)
        @php
            $t = $i / 39;
            $transform = match ($key) {
                'electrolyte' => sprintf('translate(%.2f %.2f) rotate(%.2f) scale(%.2f)', 48 * ($t - .5), 20 * ($t - .5), 12 * $t, 0.55 + 0.45 * $t),
                'juice' => sprintf('translate(%.2f %.2f) rotate(%.2f)', 70 * ($t - .5), 10 * sin($t * 3.14), 25 * $t),
                default => 'rotate('.($i * 9).')',
            };
        @endphp
        <use href="#section-{{ $category }}" transform="{{ $transform }}" />
    @endfor
</svg>
