@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'faq')

@section('content')
    <x-storefront.page-header
        :title="$studioCopy['faq_page_title']"
        eyebrow="Help"
        narrow>
        {{ $studioCopy['faq_lead_open'] }} <a href="{{ route('storefront.contact') }}" class="text-link">Contact us</a> {{ $studioCopy['faq_lead_close'] }}
    </x-storefront.page-header>

    <section class="scene faq-room" data-palette="paper" aria-label="FAQ">
        <div class="container-page faq-desk">
            @if ($groups->count() > 1)
                <nav class="topic-index" aria-label="FAQ topics">
                    @foreach ($groups as $key => $group)
                        <a href="#faq-group-{{ $key }}" data-anchor>{{ $group['label'] }}</a>
                    @endforeach
                </nav>
            @endif

            @foreach ($groups as $key => $group)
                <section id="faq-group-{{ $key }}" class="disclosure-set service-questions {{ $loop->first ? '' : 'disclosure-set-next' }}">
                    <h2 class="eyebrow">{{ $group['label'] }}</h2>
                    @foreach ($group['items'] as $faq)
                        <x-storefront.disclosure :question="$faq->question" :id="'faq-'.$faq->id">
                            <div class="prose-vita-origin">{{ \App\Support\Markdown::render($faq->answer) }}</div>
                        </x-storefront.disclosure>
                    @endforeach
                </section>
            @endforeach

            <aside class="desk-plate faq-followup" data-anchor>
                <h2>{{ $studioCopy['faq_followup_title'] }}</h2>
                <p>{{ $studioCopy['faq_followup_body'] }}</p>
                <a href="{{ route('storefront.contact') }}" class="transmit"><span>Contact us</span><i aria-hidden="true"></i></a>
            </aside>
        </div>
    </section>
@endsection
