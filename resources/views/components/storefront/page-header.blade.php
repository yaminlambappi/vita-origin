@props([
    'title',
    'eyebrow' => null,
    'narrow' => false,
    'palette' => 'ink',
    'study' => null,
])
<section {{ $attributes->class(['scene', 'room-open', "room-{$palette}", 'shared-room']) }} data-palette="{{ $palette }}" aria-labelledby="room-title">
    <div @class(['container-page', 'shared-room-grid', 'shared-room-illustrated' => $study])>
        <div>
            @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
            <h1 id="room-title" class="room-title {{ $narrow ? 'is-narrow' : '' }}">{{ $title }}</h1>
            @if ($slot->isNotEmpty())<div class="room-lead">{{ $slot }}</div>@endif
            @isset($actions)<div class="room-actions">{{ $actions }}</div>@endisset
        </div>
        @if ($study)
            <div class="catalog-specimen"><x-storefront.thread-study :form="$study" /></div>
        @endif
    </div>
</section>
