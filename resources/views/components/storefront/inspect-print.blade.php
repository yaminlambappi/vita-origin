@props(['mode', 'seed'])
<figure class="architecture-plate">
    <x-storefront.line-print :mode="$mode" :seed="$seed" dark />
    <figcaption>
        <span>Cross-section</span>
        <button type="button" data-inspect-print aria-pressed="false" hidden>Separate layers</button>
    </figcaption>
</figure>
