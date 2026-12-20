@props(['question', 'id' => null])
<details {{ $attributes->class('disclosure') }} @if ($id) id="{{ $id }}" @endif>
    <summary>
        <span class="disclosure-q">{{ $question }}</span>
        <span class="disclosure-mark" aria-hidden="true"></span>
    </summary>
    <div class="disclosure-a">{{ $slot }}</div>
</details>
