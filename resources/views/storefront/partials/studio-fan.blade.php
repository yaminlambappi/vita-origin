@php
    $studies = $studioSections['fan'] ?? [];
    $socials = array_filter($store->social_links, fn ($url) => filter_var($url, FILTER_VALIDATE_URL)
        && in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true));
    $fanTitle = explode(' ', $studioCopy[$socials ? 'studio_fan_social_title' : 'studio_fan_title'], 3);
@endphp
@if ($studies || $socials)
<section class="scene studio-fan" data-palette="ink" aria-labelledby="fan-heading" data-studio-fan>
    <header>
        <h2 id="fan-heading">
            <span>{{ implode(' ', array_slice($fanTitle, 0, 2)) }}</span>@isset($fanTitle[2])<em>{{ $fanTitle[2] }}</em>@endisset
        </h2>
    </header>
    <div class="studio-fan-cards">
        @foreach ($studies as $study)
            <div class="fan-card">
                @if (!empty($study['url']))
                    <a href="{{ url($study['url']) }}" aria-label="{{ $study['title'] }}">
                        <img src="{{ $studioImage($study['image']) }}" alt="" width="640" height="900" loading="lazy" decoding="async">
                    </a>
                @else
                    <img src="{{ $studioImage($study['image']) }}" alt="" width="640" height="900" loading="lazy" decoding="async">
                @endif
            </div>
        @endforeach
    </div>
    @if ($socials)
        <nav aria-label="Social links">
            @foreach ($socials as $network => $url)
                <a href="{{ $url }}" class="text-link">{{ ucfirst(str_replace(['_', '-'], ' ', $network)) }}</a>
            @endforeach
        </nav>
    @endif
</section>
@endif
