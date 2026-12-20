@php
    $profile = $profile ?? null;
    $plates = $studioStudies->map(function ($study) use ($profile, $studioCopy) {
        $source = $study->imageUrl($studioCopy, $profile);

        return $source ? [
            $source, $study->displayTitle($studioCopy, $profile), $study->displayCaption($studioCopy, $profile), $study->alt_text,
        ] : null;
    })->filter();
@endphp
@if ($plates->isNotEmpty())
<section class="studio-essay" data-palette="daylight" aria-labelledby="essay-heading">
    <div class="studio-essay-viewport">
        <canvas class="chapter-contours" data-contour="Vita-Origin field" data-contour-period="540" aria-hidden="true"></canvas>
        <h2 id="essay-heading" class="sr-only">{{ $essayTitle ?? $studioCopy['studio_studies_title'] }}</h2>
        <div class="studio-essay-track">
            @isset($essayTitle)<p class="essay-opening" aria-hidden="true">{{ $essayTitle }}</p>@endisset
            @foreach ($plates as [$source, $name, $caption, $altText])
                <figure class="essay-plate">
                    <figcaption>
                        <strong>{{ $name }}</strong>
                        @if ($caption)<span>{{ $caption }}</span>@endif
                    </figcaption>
                    <img src="{{ $source }}" alt="{{ $altText }}" width="960" height="640" loading="lazy" decoding="async">
                </figure>
            @endforeach
            <div class="essay-end">
                <p>{{ $studioCopy['brand_line'] ?? $store->brand_name }}</p>
            </div>
        </div>
    </div>
</section>
@endif
