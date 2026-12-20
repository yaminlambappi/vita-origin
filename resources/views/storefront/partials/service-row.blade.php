<a href="{{ $service->url() }}" class="lane" data-anchor="left">
    <span class="lane-index">{{ sprintf('%02d', $index ?? 1) }}</span>
    <span class="lane-name">{{ $service->name }}</span>
    <span class="lane-summary">{{ $service->summary }}</span>
    <span class="lane-symbol" aria-hidden="true"><x-storefront.service-symbol :category="$categorySlug ?? $service->category?->slug" /></span>
    <span class="lane-go" aria-hidden="true">Open</span>
</a>
