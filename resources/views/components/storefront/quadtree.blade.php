@props(['seed' => 'vita-origin', 'depth' => 4])
<svg {{ $attributes->class('quadtree') }} viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    @foreach (\App\Support\Quadtree::cells((string) $seed, (int) $depth) as [$x, $y, $w, $h, $order])
        <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" style="--o: {{ $order }}" />
    @endforeach
</svg>
