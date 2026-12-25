@extends('layouts.base')
@section('title', 'Manage Website — Navigation Management')
@php
    $breadcrumb = [['title' => '02 — Manage Website'], ['title' => 'Navigation Management']];
    $links = $studio->page_sections['primary_links'] ?? [
        ['title' => 'Home', 'url' => '/'],
        ['title' => 'Products', 'url' => '/products'],
        ['title' => 'About us', 'url' => '/about'],
        ['title' => 'FAQ', 'url' => '/faq'],
        ['title' => 'Contact', 'url' => '/contact'],
    ];
@endphp
@section('content')
    <x-alert />
    <form method="POST" action="{{ route('cms.navigation.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">01 · Top Announcement Bar</h3></div>
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="announcement_enabled" value="1" @checked(old('announcement_enabled', $general->announcement_enabled))><span class="form-check-label">Show Banner</span></label></div>
                    <div class="col-md-5"><label class="form-label">Banner Text</label><input type="text" name="announcement_text" class="form-control" value="{{ old('announcement_text', $general->announcement_text) }}"></div>
                    <div class="col-md-4"><label class="form-label">Banner Link</label><input type="text" name="announcement_url" class="form-control" value="{{ old('announcement_url', $general->announcement_url) }}"></div>
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">02 · Brand Wordmark &amp; Logo</h3></div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required">Brand Name</label><input type="text" name="brand_name" class="form-control" value="{{ old('brand_name', $general->brand_name) }}" required></div>
                <x-admin.media-upload name="logo" label="Navbar Brand Logo" :current-url="$general->logoUrl()" dimensions="180 × 60 px (SVG or transparent PNG)" />
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">03 · Primary Capsule Navigation Links &amp; Partner CTA</h3></div>
            <div class="card-body">
                @foreach (array_pad($links, 6, ['title' => '', 'url' => '']) as $i => $link)
                    <div class="row g-2 mb-2">
                        <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="primary_links[{{ $i }}][title]" value="{{ $link['title'] ?? '' }}" placeholder="Menu Label"></div>
                        <div class="col-md-7"><input type="text" class="form-control form-control-sm" name="primary_links[{{ $i }}][url]" value="{{ $link['url'] ?? '' }}" placeholder="/path or URL"></div>
                    </div>
                @endforeach
                <div class="row g-3 mt-3 pt-3 border-top border-secondary">
                    <div class="col-md-6"><label class="form-label">Header CTA Button Label</label><input type="text" name="nav_cta_label" class="form-control" value="{{ old('nav_cta_label', $studio->page_copy['nav_cta'] ?? 'Become a distributor') }}"></div>
                    <div class="col-md-6"><label class="form-label">Header CTA Destination</label><input type="text" name="nav_cta_url" class="form-control" value="{{ old('nav_cta_url', $studio->page_copy['nav_cta_url'] ?? '/start') }}"></div>
                </div>
                <button type="submit" class="btn btn-primary mt-4">Save Navigation</button>
            </div>
        </div>
    </form>
@endsection
