<div class="d-flex align-items-center gap-3">
    @if ($image = $study->imageUrl($studioCopy, $profile))
        <img class="rounded object-fit-cover" src="{{ $image }}" width="72" height="48" alt="" loading="lazy" decoding="async">
    @endif
    <div>
        <a class="fw-bold text-gray-900 text-hover-primary" href="{{ route('studio-studies.edit', $study) }}">
            {{ $study->displayTitle($studioCopy, $profile) ?: \App\Models\StudioStudy::SOURCES[$study->image_source] }}
        </a>
        @if ($caption = $study->displayCaption($studioCopy, $profile))
            <div class="text-muted fs-7">{{ Str::limit($caption, 100) }}</div>
        @endif
    </div>
</div>
