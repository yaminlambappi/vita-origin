@if ($store->announcement_enabled && $store->announcement_text)
    <div class="studio-announcement">
        <div class="container-page">
            <span class="announce-mark" aria-hidden="true"></span>
            @if ($store->announcement_url)
                <a href="{{ $store->announcement_url }}">{{ $store->announcement_text }}</a>
            @else
                <span>{{ $store->announcement_text }}</span>
            @endif
        </div>
    </div>
@endif
