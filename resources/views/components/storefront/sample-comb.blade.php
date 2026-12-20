@props(['count' => 42])
<svg {{ $attributes->class('sample-comb') }} viewBox="0 0 {{ (int) $count * 5 }} 16" preserveAspectRatio="none" fill="currentColor" aria-hidden="true" focusable="false">
@for ($i = 0; $i < (int) $count; $i++)
@php
    $h = 3 + (int) round(abs(sin($i * 0.73)) * 9);
    if ($i % 8 === 0) {
        $h += 4;
    }
    if ($h > 16) {
        $h = 16;
    }
@endphp
<rect x="{{ $i * 5 }}" y="{{ 16 - $h }}" width="1.35" height="{{ $h }}" style="--i: {{ $i }}" />
@endfor
</svg>
