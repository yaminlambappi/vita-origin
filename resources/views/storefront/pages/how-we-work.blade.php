@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'process')

@section('content')
    @if ($preview)
        <div class="draft-banner"><div class="container-page">Draft — this page is only visible to signed-in staff.</div></div>
    @endif

    @php
        $steps = array_values($studio?->process_steps ?? []);
        $booking = route('storefront.inquiry', ['from' => $page->url()]);
        $title = str($page->title);
    @endphp
    <section class="calendar-intro" data-palette="ink" aria-labelledby="process-title">
        <div class="calendar-title">
            <h1 id="process-title">
                @if ($title->contains(' '))
                    <span>{{ $title->beforeLast(' ') }}</span> <em>{{ $title->afterLast(' ') }}</em>
                @else
                    {{ $page->title }}
                @endif
            </h1>
            <span class="calendar-sign" aria-hidden="true">{{ $store->brand_name }}</span>
        </div>
        <div class="calendar-intro-bar">
            @if ($page->summary)<p>{{ $page->summary }}</p>@endif
            @if ($steps)
                <div class="calendar-total"><span>Stages</span><strong>{{ count($steps) }}</strong></div>
                <nav class="calendar-jumps" aria-label="Process views">
                    <a href="#process-heading">Process map <span aria-hidden="true">↪</span></a>
                    <a href="#stage-list">Stage list <span aria-hidden="true">↪</span></a>
                </nav>
            @else
                <a class="catalog-button" href="{{ $booking }}">{{ $studioCopy['nav_cta'] }} <span aria-hidden="true">↗</span></a>
            @endif
        </div>
    </section>

    @if ($steps)
        <section class="process-calendar" id="process-heading" data-palette="ink" aria-labelledby="process-map-title" data-process-map>
            <h2 id="process-map-title" class="sr-only">{{ $studioCopy['method_title'] }}</h2>
            <div class="process-board">
                <p class="process-board-name" aria-hidden="true" data-process-name>{{ $steps[0]['title'] }}</p>
                <div class="process-board-frame">
                    <div class="process-board-detail" aria-live="polite" aria-atomic="true">
                        @foreach ($steps as $step)
                            <div class="process-stage" data-process-stage="{{ $step['title'] }}" @unless ($loop->first) hidden @endunless>
                                <p class="process-board-index"><span>Stage</span><strong>{{ sprintf('%02d', $loop->iteration) }}</strong></p>
                                <div>
                                    <h3>{{ $step['title'] }}</h3>
                                    @if (filled($step['timeframe'] ?? null))<p class="process-board-time">{{ $step['timeframe'] }}</p>@endif
                                    <p>{{ $step['body'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="process-course" aria-hidden="true">
                        <svg viewBox="0 0 940 305" focusable="false">
                            <defs>
                                <path id="studio-process-course" pathLength="100" d="M55 163C136 126 219 102 317 100C423 98 498 90 554 106C620 125 721 174 866 231C892 242 897 253 877 257L807 250L698 215C663 204 633 209 606 216C570 228 544 231 498 224L438 215C417 212 411 202 430 189L547 124C555 119 550 113 540 113C494 113 454 144 415 157C378 170 324 167 317 147C312 134 348 119 374 108C345 96 315 108 286 116C246 129 196 165 156 188C123 205 81 181 55 175C42 171 42 167 55 163Z" />
                            </defs>
                            <use href="#studio-process-course" class="process-course-depth" transform="translate(0 10)" />
                            <use href="#studio-process-course" class="process-course-line" />
                            <use href="#studio-process-course" class="process-course-active" />
                        </svg>
                    </div>
                </div>
                <div class="process-map-controls" data-process-controls hidden>
                    <button type="button" data-process-next aria-label="Next stage">↪</button>
                    <button type="button" data-process-prev aria-label="Previous stage">↩</button>
                </div>
            </div>

            <section class="process-stage-list" id="stage-list" aria-labelledby="stage-list-title">
                <h2 id="stage-list-title" class="sr-only">Stage list</h2>
                <div class="process-list-labels" aria-hidden="true"><span>Stage</span><span>Work</span><span>Timing</span></div>
                <ol>
                    @foreach ($steps as $step)
                        <li id="process-stage-{{ $loop->iteration }}">
                            <a class="process-stage-row" data-process-pick="{{ $loop->index }}" href="#process-stage-{{ $loop->iteration }}">
                                <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                                <strong>{{ $step['title'] }}</strong>
                                <span>{{ $step['timeframe'] ?? '' }}</span>
                            </a>
                            <p class="process-row-body">{{ $step['body'] }}</p>
                        </li>
                    @endforeach
                </ol>
                <a class="transmit" href="{{ $booking }}"><span>{{ $studio->cta_label ?: $studioCopy['inquiry_title'] }}</span><i aria-hidden="true"></i></a>
            </section>
        </section>
    @endif

    @if (filled($page->body))
        <section class="scene reading-room" data-palette="paper" aria-label="Working together">
            <x-storefront.reading-body :markdown="$page->body" />
        </section>
    @endif
@endsection
