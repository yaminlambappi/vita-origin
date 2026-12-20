@props(['category'])

{{-- A family of ruled surfaces, built from a single repeated cross section. --}}
<svg class="specialism-art" viewBox="-125 -95 250 190" fill="none" stroke="currentColor" stroke-width=".75" aria-hidden="true">
    <defs>
        @switch($category)
            @case('software')
                <rect id="section-{{ $category }}" x="-55" y="-55" width="110" height="110" rx="12" />
                @break
            @case('rescue')
                <path id="section-{{ $category }}" d="M-99 0H-62C-36 0-38-59-12-59S3 48 32 48 48 0 75 0H99" />
                @break
            @case('media')
                <ellipse id="section-{{ $category }}" rx="61" ry="35" />
                @break
            @default
                <ellipse id="section-{{ $category }}" cx="34" rx="57" ry="32" />
        @endswitch
    </defs>
    @for ($i = 0; $i < 48; $i++)
        @php
            $t = $i / 47;
            $transform = match ($category) {
                'software' => sprintf('translate(%.2f %.2f) rotate(%.2f) scale(1 .67)', 65 * ($t - .5), 65 * (.5 - $t), 90 * $t),
                'rescue' => sprintf('translate(%.2f %.2f) scale(1 %.2f)', 38 * ($t - .5), 62 * ($t - .5), 1 - 1.6 * $t),
                'media' => sprintf('translate(%.2f 0) rotate(%.2f)', 109 * ($t - .5), 180 * $t),
                default => 'rotate('.($i * 7.5).')',
            };
        @endphp
        <use href="#section-{{ $category }}" transform="{{ $transform }}" />
    @endfor
</svg>
