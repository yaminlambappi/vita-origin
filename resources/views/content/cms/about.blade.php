@extends('layouts.base')
@section('title', 'Manage Website — About Page')
@php
    $breadcrumb = [['title' => '02 — Manage Website'], ['title' => 'About Page']];
    $sec = $page->sections ?? [];
@endphp
@section('actions')
    <a href="{{ url('/about') }}" target="_blank" class="btn btn-sm btn-light-info"><i class="fa-solid fa-eye me-1"></i> Preview About Page</a>
@endsection
@section('content')
    <x-alert />
    <form method="POST" action="{{ route('cms.about.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">01 · Brand Identity &amp; Purpose Hero</h3><span class="badge badge-light-primary">Section 01</span></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Hero Eyebrow</label><input type="text" name="sections[hero_eyebrow]" class="form-control" value="{{ old('sections.hero_eyebrow', $sec['hero_eyebrow'] ?? 'About Vita-Origin') }}"></div>
                    <div class="col-md-8"><label class="form-label required" for="title">Page Title</label><input type="text" id="title" name="title" class="form-control" value="{{ old('title', $page->title) }}" required></div>
                    <div class="col-12"><label class="form-label" for="summary">Hero Lead Summary</label><textarea id="summary" name="summary" rows="2" class="form-control">{{ old('summary', $page->summary) }}</textarea></div>
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">02 · Brand Story &amp; Operational Pillars (#studio)</h3><span class="badge badge-light-primary">Section 02</span></div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required" for="body">Brand Story Body</label><textarea id="body" name="body" rows="5" class="form-control" required>{{ old('body', $page->body) }}</textarea></div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Pillar 01</label><input type="text" name="sections[pillar_1_title]" class="form-control form-control-sm mb-2" value="{{ old('sections.pillar_1_title', $sec['pillar_1_title'] ?? 'Focused Beverage Craft') }}"><textarea name="sections[pillar_1_body]" rows="2" class="form-control form-control-sm">{{ old('sections.pillar_1_body', $sec['pillar_1_body'] ?? 'Dedicated to water, electrolytes, and fruit juices.') }}</textarea></div>
                    <div class="col-md-6"><label class="form-label">Pillar 02</label><input type="text" name="sections[pillar_2_title]" class="form-control form-control-sm mb-2" value="{{ old('sections.pillar_2_title', $sec['pillar_2_title'] ?? 'Verified Information Only') }}"><textarea name="sections[pillar_2_body]" rows="2" class="form-control form-control-sm">{{ old('sections.pillar_2_body', $sec['pillar_2_body'] ?? 'We publish only approved product specifications.') }}</textarea></div>
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">03 &amp; 04 · Portfolio &amp; Manufacturing Quality Philosophy (#about-quality)</h3><span class="badge badge-light-primary">Sections 03–04</span></div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label">Quality Heading</label><input type="text" name="sections[quality_heading]" class="form-control" value="{{ old('sections.quality_heading', $sec['quality_heading'] ?? 'Controlled from input to release.') }}"></div>
                    <div class="col-md-6"><label class="form-label">Quality Lead</label><input type="text" name="sections[quality_lead]" class="form-control" value="{{ old('sections.quality_lead', $sec['quality_lead'] ?? 'Quality assurance is built into the operational workflow.') }}"></div>
                </div>
                <x-admin.media-upload name="quality_image" label="Quality & Laboratory Illustration" :current-url="$sec['quality_image_url'] ?? asset('liquid/filling.webp')" alt-name="quality_image_alt" dimensions="960 × 640 px" />
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">05 &amp; 06 · Vision, SEO Metadata &amp; Publication</h3></div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label" for="meta_title">Meta Title</label><input type="text" id="meta_title" name="meta_title" class="form-control" value="{{ old('meta_title', $page->meta_title ?: $page->title) }}"></div>
                    <div class="col-md-6"><label class="form-label" for="meta_description">Meta Description</label><input type="text" id="meta_description" name="meta_description" class="form-control" value="{{ old('meta_description', $page->meta_description) }}"></div>
                </div>
                <x-admin.media-upload name="og_image" label="About Page Open Graph Image" :current-url="$page->og_image_path ? Storage::disk('public')->url($page->og_image_path) : null" alt-name="og_image_alt" dimensions="1200 × 630 px" />
                <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary">
                    <label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))><span class="form-check-label">Published</span></label>
                    <button type="submit" class="btn btn-primary">Save &amp; Publish About Page</button>
                </div>
            </div>
        </div>
    </form>
@endsection
