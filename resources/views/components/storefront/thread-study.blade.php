@props(['form' => 'knot', 'cycle' => false])
@php
    $poster = match ($form) {
        'signal' => 'ruled-ink.svg',
        'ruled' => 'ruled-paper.svg',
        default => 'knot-ink.svg',
    };
@endphp
<div {{ $attributes->class('thread-study') }} data-thread-study="{{ $form }}" @if ($cycle) data-cycle-knot @endif aria-hidden="true">
    <img src="{{ asset('img/threads/'.$poster) }}" alt="" width="900" height="900" decoding="async">
    <canvas hidden></canvas>
</div>
