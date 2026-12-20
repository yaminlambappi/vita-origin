<div class="sample-grid">
    @foreach ($clips as $clip)
        <article class="sample-tile">
            <video class="w-full h-auto" width="{{ ($clip['orientation'] ?? 'landscape') === 'portrait' ? 720 : 1280 }}" height="{{ ($clip['orientation'] ?? 'landscape') === 'portrait' ? 1280 : 720 }}" controls loading="lazy" preload="none" playsinline
                poster="{{ $clip['poster_url'] }}" aria-labelledby="sample-{{ $loop->index }}" aria-describedby="sample-description-{{ $loop->index }}">
                <source src="{{ $clip['video_url'] }}" type="video/mp4">
                @if (!empty($clip['captions_url']))
                    <track kind="captions" src="{{ $clip['captions_url'] }}" srclang="en" label="English">
                @endif
                <a class="text-link" href="{{ $clip['video_url'] }}">Download this sample</a>
            </video>
            <div class="journal-body">
                <p class="eyebrow">{{ $studioCopy['demos_title'] }} · {{ $clip['duration'] }}</p>
                <h2 id="sample-{{ $loop->index }}">{{ $clip['title'] }}</h2>
                <p id="sample-description-{{ $loop->index }}">{{ $clip['description'] }}</p>
            </div>
        </article>
    @endforeach
</div>
