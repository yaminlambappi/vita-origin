<a href="{{ $project->url() }}" class="exhibit">
    <figure class="exhibit-plate" data-resolve>
        @if ($cover = $project->coverUrl())
            <img src="{{ $cover }}" alt="{{ $project->title }}" loading="lazy" width="960" height="600">
        @else
            <canvas data-contour="{{ $project->slug }}" data-contour-levels="-0.8 -0.3 0.2 0.7" data-contour-period="160" aria-hidden="true"></canvas>
        @endif
        <x-storefront.quadtree :seed="$project->slug" />
        <i class="crop crop-tl" aria-hidden="true"></i><i class="crop crop-br" aria-hidden="true"></i>
    </figure>
    <div>
        <h3>{{ $project->title }}</h3>
        <p>{{ $project->summary }}</p>
    </div>
</a>
