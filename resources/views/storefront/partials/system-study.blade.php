@php
    $studies = [
        ['Gathered quire', 'quire-gathered', 'Nine curved leaves bound to one spine, nearly closed into a single membrane.'],
        ['Opened quire', 'quire-opened', 'The signature quire: curved leaves open from a shared spine, one leaf notched.'],
        ['Separated quire', 'quire-separated', 'The same leaves drawn apart along the spine, still one object.'],
    ];
    $active = 1;
    $poster = asset('img/studies/'.$studies[$active][1].'.svg');
@endphp
@push('head')
    <link rel="preload" as="image" href="{{ $poster }}" fetchpriority="high">
@endpush
<figure class="quire" data-study aria-label="The quire, a sculpture of bound computational leaves">
    <div class="quire-stage">
        <img class="quire-poster" src="{{ $poster }}" width="1120" height="1000" alt="{{ $studies[$active][2] }}" fetchpriority="high" data-study-image>
        <canvas class="sculpture-canvas" aria-hidden="true" hidden></canvas>
        <button class="motion-control" type="button" data-motion hidden>Pause</button>
    </div>
    <figcaption>
        <span class="study-name" aria-live="polite"><span data-study-index>0{{ $active + 1 }}</span><span class="study-slash" aria-hidden="true">/</span><span data-study-name>{{ $studies[$active][0] }}</span></span>
        <div class="study-switch" role="group" aria-label="Quire states" hidden>
            @foreach ($studies as [$name, $file, $description])
                <button type="button" data-study-select data-image="{{ asset('img/studies/'.$file.'.svg') }}" data-phone="{{ asset('img/studies/'.$file.'.svg') }}" data-small="{{ asset('img/studies/'.$file.'.svg') }}" data-name="{{ $name }}" data-description="{{ $description }}"
                    aria-label="Show the {{ strtolower($name) }}" aria-pressed="{{ $loop->index === $active ? 'true' : 'false' }}"><span aria-hidden="true">0{{ $loop->iteration }}</span></button>
            @endforeach
        </div>
    </figcaption>
</figure>
