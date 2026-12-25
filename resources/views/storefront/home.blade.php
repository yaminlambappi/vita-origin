@extends('storefront.layouts.app')
@section('room', 'home')

@section('content')
    @if($chapters->isNotEmpty())
        <div class="journey" data-journey>
            <div class="camera" aria-hidden="true"><canvas hidden></canvas></div>
            @foreach($chapters as $i => $category)
                @php
                    $family = $category->slug;
                    $chapter = $art[$family];
                    $previous = $chapters[($i + count($chapters) - 1) % count($chapters)]->slug;
                    $next = $chapters[($i + 1) % count($chapters)]->slug;
                @endphp
                <section class="chapter" id="{{ $family }}" data-family="{{ $family }}" data-product="{{ $category->services->first()->slug }}" aria-labelledby="{{ $family }}-title">
                    <div class="swell" aria-hidden="true"></div>
                    <div class="container-page composition">
                        <div class="campaign">
                            <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> {{ $category->name }}</p>
                            <h{{ $i ? 2 : 1 }} class="headline" id="{{ $family }}-title">{{ $chapter['first'] }}<br>{{ $chapter['second'] }} <em>{{ $chapter['accent'] }}</em></h{{ $i ? 2 : 1 }}>
                            <p class="lead">{{ $chapter['body'] }}</p>
                            <a class="pill" href="{{ route('storefront.products.index', ['family' => $family]) }}">Explore products <x-storefront.liquid-icon name="next"/></a>
                        </div>
                        <div class="bottle" aria-hidden="true">
                            <img src="{{ asset('liquid/'.$family.'.webp') }}" alt="" fetchpriority="{{ $i ? 'low' : 'high' }}" loading="{{ $i ? 'lazy' : 'eager' }}">
                        </div>
                        <div class="controls">
                            @if(count($chapters) > 1)
                                <div class="pager">
                                    <a class="circle" href="#{{ $previous }}" aria-label="Previous drink"><x-storefront.liquid-icon name="prev"/></a>
                                    <a class="circle" href="#{{ $next }}" aria-label="Next drink"><x-storefront.liquid-icon name="next"/></a>
                                    <span class="count">0{{ $i + 1 }} <span class="track" style="--progress:{{ ($i+1)*100/count($chapters) }}%"></span> 0{{ count($chapters) }}</span>
                                </div>
                            @endif
                            <a href="#{{ $loop->last ? 'range' : $next }}" class="scroll"><x-storefront.liquid-icon name="scroll"/> Scroll to explore</a>
                            <nav class="families" aria-label="Beverage selection">
                                @foreach ($chapters as $choice)
                                    <a href="#{{ $choice->slug }}" @if($family === $choice->slug)aria-current="true"@endif>
                                        <x-storefront.liquid-icon :name="$choice->slug"/>{{ $art[$choice->slug]['label'] }}
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                    </div>
                </section>
            @endforeach
        </div>
    @endif

    {{-- 02. Explore Our Beverage Families --}}
    @if($serviceCategories->isNotEmpty())
        <section id="families" class="families-showcase" aria-labelledby="families-heading">
            <div class="container-page">
                <header class="section-editorial-head" data-reveal>
                    <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> {{ $studio->hero_eyebrow ?: 'Explore Our Beverage Families' }}</p>
                    @if($chapters->isEmpty())
                        <h1 id="families-heading">{{ $studio->hero_title ?: $store->brand_name }}</h1>
                    @else
                        <h2 id="families-heading">Three worlds of <em>refreshment.</em></h2>
                    @endif
                    <p class="lead">{{ $studio->hero_title ?: 'Refreshment made with care.' }} {{ $studio->hero_body }}</p>
                </header>

                <div class="family-worlds">
                    @foreach($serviceCategories as $index => $category)
                        @php
                            $slug = $category->slug;
                            $meta = [
                                'water' => ['kicker' => 'Crystalline · Pure · Still & Sparkling', 'em' => 'in motion.'],
                                'electrolyte' => ['kicker' => 'Teal · Lime · Isotonic Pace', 'em' => 'momentum.'],
                                'juice' => ['kicker' => 'Warm · Vibrant · Orchard Press', 'em' => 'character.'],
                            ][$slug] ?? ['kicker' => $category->name, 'em' => 'range.'];
                            $leadProduct = $category->services->first();
                            $leadImage = $leadProduct?->imageUrl() ?: (in_array($slug, ['water','electrolyte','juice'], true) ? asset('liquid/'.$slug.'.webp') : null);
                        @endphp
                        <article class="family-portal" data-family="{{ $slug }}" data-reveal data-tilt-card style="--portal-index:{{ $index }}">
                            <div class="family-portal-swell" aria-hidden="true"></div>
                            <div class="family-portal-content">
                                <span class="family-portal-index">0{{ $index + 1 }} · {{ $meta['kicker'] }}</span>
                                <h3>{{ $category->name }} — <em>{{ $meta['em'] }}</em></h3>
                                <p class="family-portal-desc">{{ $category->summary }}</p>

                                <ul class="family-portal-skus" aria-label="{{ $category->name }} products">
                                    @foreach($category->services->take(3) as $sku)
                                        <li>
                                            <a href="{{ $sku->url() }}">
                                                <x-storefront.liquid-icon :name="$slug"/>
                                                <span>{{ $sku->name }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="family-portal-footer">
                                    <span class="family-portal-count">{{ $category->services->count() }} {{ \Illuminate\Support\Str::plural('product', $category->services->count()) }}</span>
                                    <a class="pill" href="{{ route('storefront.products.index', ['family' => $slug]) }}">
                                        Explore {{ strtolower($category->name) }} <x-storefront.liquid-icon name="next"/>
                                    </a>
                                </div>
                            </div>
                            <div class="family-portal-stage" aria-hidden="true">
                                <div class="family-portal-halo"></div>
                                @if($leadImage)
                                    <img src="{{ $leadImage }}" alt="" loading="lazy" class="family-portal-bottle">
                                @else
                                    <div class="family-portal-symbol"><x-storefront.liquid-icon :name="$slug"/></div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @else
        <section class="container-page range">
            <h1>{{ $studio->hero_title ?: $store->brand_name }}</h1>
            <p class="lead">{{ $studio->hero_body }}</p>
        </section>
    @endif
    {{-- 03. Discover Our Products --}}
    <section id="range" class="range-showcase" data-home-showcase aria-labelledby="range-heading">
        <div class="container-page range">
            <header class="range-header" data-reveal>
                <div>
                    <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Discover Our Products</p>
                    <h2 id="range-heading">Crafted across every <em>bottle.</em></h2>
                </div>
                @if($serviceCategories->count() > 1)
                    <nav class="filters" aria-label="Filter showcase by beverage family" data-home-filters>
                        <button type="button" class="filter-tab" data-home-filter="all" aria-pressed="true" aria-current="true">
                            <x-storefront.liquid-icon name="waves"/> All products
                        </button>
                        @foreach($serviceCategories as $category)
                            <button type="button" class="filter-tab" data-home-filter="{{ $category->slug }}" data-family="{{ $category->slug }}" aria-pressed="false">
                                <x-storefront.liquid-icon :name="$category->slug"/> {{ $category->name }}
                            </button>
                        @endforeach
                    </nav>
                @else
                    <p class="sr-only">All products</p>
                @endif
            </header>

            <div class="range-stage" data-home-stage>
                @include('storefront.partials.range', ['categories' => $serviceCategories])
            </div>

            @if($hasPublishedServices)
                <div class="range-footer" data-reveal>
                    <a class="pill" href="{{ route('storefront.products.index') }}" data-home-catalog-link>
                        Full product catalogue <x-storefront.liquid-icon name="next"/>
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- 04. From Origin to Refreshment --}}
    @if($chapters->isNotEmpty())
        <section id="origin" class="origin-story" aria-labelledby="origin-heading">
            <div class="container-page">
                <div class="origin-grid">
                    <div class="origin-visual" data-reveal>
                        <div class="origin-vessel">
                            <div class="origin-liquid-aura" aria-hidden="true"></div>
                            <img src="{{ $studio->page_copy['home_filling_image'] ?? asset('liquid/filling.webp') }}" width="960" height="640" loading="lazy" alt="Concept illustration of a filling line with laboratory glassware">
                            <div class="origin-badge-strip">
                                <span><x-storefront.liquid-icon name="shield"/> Quarantine-to-Release QA</span>
                                <span><x-storefront.liquid-icon name="flask"/> Full Lot Genealogy</span>
                            </div>
                        </div>
                    </div>
                    <div class="origin-narrative" data-reveal>
                        <p class="eyebrow"><x-storefront.liquid-icon name="flask"/> From Origin to Refreshment</p>
                        <h2 id="origin-heading">Inside every <em>bottle.</em></h2>
                        <p class="lead">{{ $studio->intro }}</p>

                        @php
                            $originPillars = !empty($studio->page_sections['origin_pillars']) && is_array($studio->page_sections['origin_pillars'])
                                ? $studio->page_sections['origin_pillars']
                                : [
                                    ['title' => 'Qualified Inputs & Receiving', 'body' => 'Source water, electrolytes, fruit ingredients, and packaging enter through controlled receiving and quarantine verification before line issue.'],
                                    ['title' => 'Controlled Formulation & Filling', 'body' => 'Each beverage family is blended and bottled under version-locked batch sheets with continuous in-process checks and lot coding.'],
                                    ['title' => 'Authorized Quality Release', 'body' => 'Finished goods remain in quarantine until laboratory inspection and authorized quality assurance release clear every batch for dispatch.'],
                                ];
                        @endphp
                        <ol class="origin-pillars">
                            @foreach($originPillars as $idx => $pillar)
                                <li>
                                    <span class="origin-step-num">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    <div>
                                        <h3>{{ $pillar['title'] ?? '' }}</h3>
                                        <p>{{ $pillar['body'] ?? '' }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>

                        <div class="origin-callout">
                            <p>Looking for ingredient information or have a question about a batch? Tell us the product name and the code on the label.</p>
                            <a href="{{ route('storefront.contact', ['type' => 'support']) }}" class="pill">
                                Ask our team <x-storefront.liquid-icon name="next"/>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        {{-- 05. Refreshment for Every Moment --}}
        <section id="moments" class="moments-section" aria-labelledby="moments-heading">
            <div class="container-page">
                <header class="section-editorial-head" data-reveal>
                    <p class="eyebrow"><x-storefront.liquid-icon name="spark"/> Everyday Occasions</p>
                    <h2 id="moments-heading">Refreshment for <em>every moment.</em></h2>
                    <p class="lead">From quiet morning routines to high-output training and shared dining tables, each {{ $store->brand_name }} beverage family is formatted for the moments people reach for refreshment.</p>
                </header>

                <div class="moments-triptych">
                    @foreach($chapters as $index => $category)
                        @php
                            $slug = $category->slug;
                            $occasion = [
                                'water' => [
                                    'time' => 'All-Day Clarity',
                                    'title' => 'Desk, Dining & Daily Flow',
                                    'italic' => 'Pure balance.',
                                    'copy' => 'Crisp still and sparkling drinking water formatted for morning hydration, hospitality table service, boardrooms, and family homes.',
                                    'moments' => ['Workplace & study', 'Restaurant table service', 'Family pantry reserve'],
                                ],
                                'electrolyte' => [
                                    'time' => 'Active Pace',
                                    'title' => 'Commute, Training & Heat',
                                    'italic' => 'Steady drive.',
                                    'copy' => 'Ergonomic sport-cap electrolyte drinks built for gym sessions, outdoor shifts, travel coolers, and warm-weather replenishment.',
                                    'moments' => ['Fitness & endurance', 'On-the-move commutes', 'Warm-climate recovery'],
                                ],
                                'juice' => [
                                    'time' => 'Table & Gathering',
                                    'title' => 'Breakfast Rush & Sunlit Hours',
                                    'italic' => 'Vibrant taste.',
                                    'copy' => 'Golden orchard and tropical fruit juices that bring bright colour and natural fruit character to cafés, brunch counters, and afternoon breaks.',
                                    'moments' => ['Breakfast & café counters', 'Afternoon social hours', 'Hospitality & catering'],
                                ],
                            ][$slug] ?? [
                                'time' => $category->name,
                                'title' => $category->name,
                                'italic' => 'Refreshment.',
                                'copy' => $category->summary,
                                'moments' => ['Retail shelves', 'Wholesale distribution'],
                            ];
                        @endphp
                        <article class="moment-panel" data-family="{{ $slug }}" data-reveal>
                            <div class="moment-panel-backdrop" aria-hidden="true"></div>
                            <div class="moment-panel-top">
                                <span class="moment-time-chip"><x-storefront.liquid-icon :name="$slug"/> {{ $occasion['time'] }}</span>
                                <span class="moment-number">0{{ $index + 1 }}</span>
                            </div>
                            <div class="moment-panel-bottle-wrap" aria-hidden="true">
                                <img src="{{ asset('liquid/'.$slug.'.webp') }}" alt="" loading="lazy" class="moment-panel-bottle">
                            </div>
                            <div class="moment-panel-body">
                                <h3>{{ $occasion['title'] }} <em>{{ $occasion['italic'] }}</em></h3>
                                <p>{{ $occasion['copy'] }}</p>
                                <ul class="moment-tags" aria-label="Occasions">
                                    @foreach($occasion['moments'] as $tag)
                                        <li>{{ $tag }}</li>
                                    @endforeach
                                </ul>
                                <a class="moment-link" href="{{ route('storefront.products.index', ['family' => $slug]) }}">
                                    Discover {{ strtolower($category->name) }} <x-storefront.liquid-icon name="next"/>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 06. Distribution & Business Partnerships --}}
    @include('storefront.partials.partner')
@endsection
