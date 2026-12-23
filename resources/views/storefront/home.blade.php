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
    <section id="range" class="container-page range">
        <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> All products</p>
        @if($chapters->isEmpty())
            <h1>{{ $studio->hero_title ?: $store->brand_name }}</h1>
        @else
            <h2>{{ $studio->hero_title ?: $store->brand_name }}</h2>
        @endif
        @include('storefront.partials.range', ['categories' => $serviceCategories])
        @if($hasPublishedServices)
            <a class="pill" href="{{ route('storefront.products.index') }}">Full product catalogue <x-storefront.liquid-icon name="next"/></a>
        @endif
    </section>
    @if($chapters->isNotEmpty())
        <section class="container-page production">
            <img src="{{ asset('liquid/filling.webp') }}" width="960" height="640" loading="lazy" alt="Concept illustration of a filling line with laboratory glassware">
            <div>
                <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Product information</p>
                <h2>Inside the <em>bottle.</em></h2>
                <p class="lead">Looking for ingredient information or have a question about a batch? Tell us the product name and the code on the label.</p>
                <a href="{{ route('storefront.contact', ['type'=>'support']) }}" class="pill">Ask our team <x-storefront.liquid-icon name="next"/></a>
            </div>
        </section>
    @endif
    @include('storefront.partials.partner')
@endsection
