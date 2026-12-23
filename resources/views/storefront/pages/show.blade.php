@extends('storefront.layouts.app')

@section('tone', 'paper')
@section('room', 'page')

@section('content')
    @if ($preview)
        <div class="draft-banner"><div class="container-page">Draft — this page is only visible to signed-in staff.</div></div>
    @endif

    @php
        $isLegal = $page->footer_group === 'legal' && $page->slug !== 'about';
    @endphp

    <x-storefront.page-header
        :title="$page->title"
        :eyebrow="$isLegal ? 'Legal' : $store->brand_name"
        palette="paper"
        narrow>
        {{ $page->summary }}
        @if ($isLegal && $page->updated_at)
            <span class="mt-3 block text-sm">Last updated {{ $page->updated_at->format('j F Y') }}</span>
        @endif
    </x-storefront.page-header>

    <section class="scene reading-room" data-palette="paper" aria-label="Page body">
        <x-storefront.reading-body :markdown="$page->body">
            @if ($page->slug === 'support')
                <nav class="way-index" aria-label="Support">
                    @foreach ($studioSections['support_links'] ?? [] as $link)
                        <a href="{{ url($link['url']) }}" data-anchor>
                            <span class="mono">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <strong>{{ $link['title'] }}</strong>
                            @if (!empty($link['caption']))
                                <span>{{ strtr($link['caption'], [':brand' => $store->brand_name, ':support_reply' => $store->support_response_time ? 'We usually reply '.$store->support_response_time : 'Send us a message']) }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            @endif
        </x-storefront.reading-body>
    </section>
@endsection
