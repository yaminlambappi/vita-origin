@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'faq')

@section('content')
    <x-storefront.page-header
        :title="'Frequently asked questions'"
        eyebrow="Support & Product Information"
        narrow>
        Have a question about our beverage families, pack formats, quality release, or regional distribution? <a href="{{ route('storefront.contact') }}" class="text-link">Contact our team</a> or submit a <a href="{{ route('storefront.inquiry') }}" class="text-link">distributor enquiry</a>.
    </x-storefront.page-header>

    <section class="scene faq-room" data-palette="paper" aria-label="FAQ">
        <div class="container-page faq-desk">
            @if ($groups->count() > 1)
                <nav class="topic-index" aria-label="FAQ topics">
                    @foreach ($groups as $key => $group)
                        <a href="#faq-group-{{ $key }}" class="pill pill-ghost" data-anchor>{{ $group['label'] }}</a>
                    @endforeach
                </nav>
            @endif

            @foreach ($groups as $key => $group)
                <section id="faq-group-{{ $key }}" class="disclosure-set service-questions {{ $loop->first ? '' : 'disclosure-set-next' }}">
                    <h2 class="eyebrow"><x-storefront.liquid-icon name="waves"/> {{ $group['label'] }}</h2>
                    @foreach ($group['items'] as $faq)
                        <x-storefront.disclosure :question="$faq->question" :id="'faq-'.$faq->id">
                            <div class="prose-vita-origin">{{ \App\Support\Markdown::render($faq->answer) }}</div>
                        </x-storefront.disclosure>
                    @endforeach
                </section>
            @endforeach

            <aside class="desk-plate faq-followup" data-anchor>
                <p class="eyebrow"><x-storefront.liquid-icon name="spark"/> Direct Assistance</p>
                <h2>Still have <em>questions?</em></h2>
                <p>Our commercial and product support teams are ready to assist with batch inquiries, pack specifications, and regional distribution terms.</p>
                <div class="hero-actions">
                    <a href="{{ route('storefront.contact') }}" class="pill">Contact us <x-storefront.liquid-icon name="next"/></a>
                    <a href="{{ route('storefront.inquiry') }}" class="pill pill-ghost">Distributor enquiry <x-storefront.liquid-icon name="out"/></a>
                </div>
            </aside>
        </div>
    </section>

    @include('storefront.partials.partner')
@endsection
