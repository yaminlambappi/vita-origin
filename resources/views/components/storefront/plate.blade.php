@props(['number' => '01', 'title' => '', 'lines' => []])
<p {{ $attributes->class('plate-label') }} aria-hidden="true">
    <span class="plate-number">Plate {{ $number }}</span>
    <span class="plate-title">{{ $title }}</span>
    @foreach ($lines as $line)
        <span>{{ $line }}</span>
    @endforeach
</p>
