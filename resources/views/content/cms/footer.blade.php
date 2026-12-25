@extends('layouts.base')
@section('title', 'Manage Website — Footer Management')
@php
    $breadcrumb = [['title' => '02 — Manage Website'], ['title' => 'Footer Management']];
    $footerLinks = $studio->page_sections['footer_links'] ?? [
        ['title' => 'Home', 'url' => '/'],
        ['title' => 'Products', 'url' => '/products'],
        ['title' => 'About', 'url' => '/about'],
        ['title' => 'Contact', 'url' => '/contact'],
    ];
@endphp
@section('content')
    <x-alert />
    <form method="POST" action="{{ route('cms.footer.update') }}">
        @csrf @method('PUT')
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">01 · Shore Finale Showcase &amp; Brand Tagline</h3></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label required">Brand Tagline</label><input type="text" name="tagline" class="form-control" value="{{ old('tagline', $general->tagline) }}" required></div>
                    <div class="col-md-6"><label class="form-label required">Copyright / Footer Text</label><input type="text" name="footer_text" class="form-control" value="{{ old('footer_text', $general->footer_text) }}" required></div>
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">02 · Footer Navigation Links &amp; Social Profiles</h3></div>
            <div class="card-body">
                @foreach (array_pad($footerLinks, 6, ['title' => '', 'url' => '']) as $i => $link)
                    <div class="row g-2 mb-2">
                        <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="footer_links[{{ $i }}][title]" value="{{ $link['title'] ?? '' }}" placeholder="Label"></div>
                        <div class="col-md-7"><input type="text" class="form-control form-control-sm" name="footer_links[{{ $i }}][url]" value="{{ $link['url'] ?? '' }}" placeholder="/url"></div>
                    </div>
                @endforeach
                <div class="row g-3 mt-3">
                    @foreach (['linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X / Twitter'] as $net => $label)
                        <div class="col-md-3"><label class="form-label fs-8">{{ $label }}</label><input type="url" class="form-control form-control-sm" name="social_links[{{ $net }}]" value="{{ $general->social_links[$net] ?? '' }}" placeholder="https://"></div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">03 · Trade &amp; Range Newsletter Card</h3></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3 d-flex align-items-center"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="newsletter_enabled" value="1" @checked(old('newsletter_enabled', $integrations->newsletter_enabled))><span class="form-check-label">Enable Newsletter</span></label></div>
                    <div class="col-md-4"><label class="form-label">Heading</label><input type="text" name="newsletter_title" class="form-control" value="{{ old('newsletter_title', $integrations->newsletter_title) }}"></div>
                    <div class="col-md-5"><label class="form-label">Description</label><input type="text" name="newsletter_body" class="form-control" value="{{ old('newsletter_body', $integrations->newsletter_body) }}"></div>
                </div>
                <button type="submit" class="btn btn-primary mt-4">Save Footer Configuration</button>
            </div>
        </div>
    </form>
@endsection
