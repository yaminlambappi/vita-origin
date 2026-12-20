<header @class(['studio-header', 'header-ink' => ($tone ?? 'paper') === 'ink'])>
    <div class="studio-navbar">
        <a class="corner-wordmark" href="{{ route('storefront.home') }}" aria-label="{{ $store->brand_name }} home">
            @if (preg_match('/\A(.+?)(?<=\p{Ll})(\p{Lu}\S*)\z/u', $store->brand_name, $brandParts))
                <span aria-hidden="true">{{ $brandParts[1] }}</span><strong aria-hidden="true">{{ $brandParts[2] }}</strong>
            @else
                {{ $store->brand_name }}
            @endif
        </a>
        <span class="corner-initials" aria-hidden="true">{{ $studioInitials }}</span>
        <div class="header-tools">
            <a class="corner-book" href="{{ route('storefront.inquiry') }}"><span>{{ $studioCopy['nav_cta'] }}</span></a>
            <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="site-menu" hidden>
                <span data-nav-label class="sr-only">Menu</span>
                <span class="nav-toggle-icon" aria-hidden="true"></span>
            </button>
        </div>
    </div>
    <nav id="site-menu" class="mobile-index" aria-label="Main" data-nav-menu hidden>
        <canvas class="mobile-index-field" data-contour="mobile-index" data-contour-levels="-0.6 0 0.6" data-contour-period="220" aria-hidden="true"></canvas>
        <div class="index-gallery" aria-hidden="true">
            @foreach ($studioSections['menu_images'] ?? [] as $image)
                <figure><img src="{{ $studioImage($image['image']) }}" alt="" width="640" height="640" loading="lazy" decoding="async"></figure>
            @endforeach
        </div>
        <div class="index-links">
            <ol>
                @foreach ($primaryLinks as $link)
                    <li><a href="{{ $link['url'] }}" @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a></li>
                @endforeach
            </ol>
            <div class="mobile-index-foot">
                <ul class="index-secondary">
                    @foreach ($secondaryLinks as $link)
                        <li><a href="{{ $link['url'] }}" @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
                <button type="button" class="motion-toggle" data-motion-toggle aria-pressed="false" aria-label="Pause motion" hidden>
                    <span class="motion-glyph" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                    <span class="motion-label" data-motion-label>Motion on</span>
                </button>
            </div>
        </div>
    </nav>
    <noscript>
        <nav class="studio-mobile-fallback" aria-label="Main">
            @foreach ([...$primaryLinks, ...$secondaryLinks] as $link)
                <a href="{{ $link['url'] }}" @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
            @endforeach
        </nav>
    </noscript>
</header>
