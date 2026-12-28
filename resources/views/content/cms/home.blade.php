@extends('layouts.base')
@section('title', 'Manage Website — Home Page')
@php
    $breadcrumb = [['title' => 'Manage Website'], ['title' => 'Home Page']];
    $chaptersConfig = $studio->page_sections['home_chapters'] ?? [];
    $pillars = $studio->page_sections['origin_pillars'] ?? [
        ['title' => 'Qualified Inputs & Receiving', 'body' => 'Source water, electrolytes, fruit ingredients, and packaging enter through controlled receiving and quarantine verification before line issue.'],
        ['title' => 'Controlled Formulation & Filling', 'body' => 'Each beverage family is blended and bottled under version-locked batch sheets with continuous in-process checks and lot coding.'],
        ['title' => 'Authorized Quality Release', 'body' => 'Finished goods remain in quarantine until laboratory inspection and authorized quality assurance release clear every batch for dispatch.'],
    ];
@endphp

@section('actions')
    <a href="{{ route('storefront.home') }}" target="_blank" class="btn btn-sm btn-light-info">
        <i class="fa-solid fa-eye me-1"></i> Preview Home Page
    </a>
@endsection

@section('content')
    <x-alert />

    <form method="POST" action="{{ route('cms.home.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @if ($editingDraft)
            <input type="hidden" name="draft_id" value="{{ $draft->id }}">
            <div class="alert alert-warning">Editing your saved draft. Preview Home Page shows the published version.
                <a href="{{ route('cms.home.edit') }}">Edit published version</a>
            </div>
        @elseif ($draft)
            <div class="alert alert-info"><a href="{{ route('cms.home.edit', ['draft' => 1]) }}">Resume your saved draft</a></div>
        @endif

        {{-- Section 01: 3D Liquid Hero Journey & Beverage Chapters --}}
        <div class="card mb-4" data-cms-section="01-hero-journey">
            <div class="card-header">
                <div>
                    <h3 class="card-title mb-1">01 · Hero Section &amp; 3D Beverage Chapters</h3>
                    <div class="text-muted fs-7">Publishing updates this bottle across the website. Individual product photos stay separate. Use one upright bottle per image with a transparent background. PNG or WebP, up to 8 MB and 4096 px per side. Removing a custom image restores the original bottle when published.</div>
                </div>
                <span class="badge badge-light-primary">Frontend Section 01</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($art as $family => $defaults)
                        @php
                            $ch = $chaptersConfig[$family] ?? $defaults;
                            $imageField = "hero_{$family}_image";
                        @endphp
                        <div class="col-xl-4">
                            <div class="border rounded p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge badge-light-info text-uppercase">{{ $family }}</span>
                                </div>
                                <x-admin.media-upload
                                    :name="$imageField"
                                    label="Hero bottle image"
                                    :current-url="$heroImages[$family]['url'] ?? asset('liquid/'.$family.'.webp')"
                                    :alt-name="$imageField.'_alt'"
                                    :alt-value="$heroImages[$family]['alt'] ?? ''"
                                    :remove-name="isset($studio->page_sections['home_hero_images'][$family]) ? 'remove_'.$imageField : null"
                                    accept="image/png,image/webp"
                                    dimensions="1400 px tall"
                                />
                                <div class="mb-2">
                                    <label class="form-label fs-8">Nav Label</label>
                                    <input type="text" class="form-control form-control-sm" name="chapters[{{ $family }}][label]" value="{{ old("chapters.{$family}.label", $ch['label'] ?? $defaults['label']) }}">
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-4"><input type="text" class="form-control form-control-sm" name="chapters[{{ $family }}][first]" value="{{ old("chapters.{$family}.first", $ch['first'] ?? $defaults['first']) }}" placeholder="Line 1"></div>
                                    <div class="col-4"><input type="text" class="form-control form-control-sm" name="chapters[{{ $family }}][second]" value="{{ old("chapters.{$family}.second", $ch['second'] ?? $defaults['second']) }}" placeholder="Line 2"></div>
                                    <div class="col-4"><input type="text" class="form-control form-control-sm" name="chapters[{{ $family }}][accent]" value="{{ old("chapters.{$family}.accent", $ch['accent'] ?? $defaults['accent']) }}" placeholder="Accent"></div>
                                </div>
                                <textarea class="form-control form-control-sm" rows="2" name="chapters[{{ $family }}][body]">{{ old("chapters.{$family}.body", $ch['body'] ?? $defaults['body']) }}</textarea>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Section 02: Brand Introduction (#families) --}}
        <div class="card mb-4" data-cms-section="02-brand-intro">
            <div class="card-header">
                <h3 class="card-title">02 · Brand Introduction &amp; Beverage Families (#families)</h3>
                <span class="badge badge-light-primary">Frontend Section 02</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label required" for="hero_eyebrow">Section Eyebrow</label>
                        <input type="text" id="hero_eyebrow" name="hero_eyebrow" class="form-control" value="{{ old('hero_eyebrow', $studio->hero_eyebrow) }}" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label required" for="hero_title">Brand Introduction Headline</label>
                        <input type="text" id="hero_title" name="hero_title" class="form-control" value="{{ old('hero_title', $studio->hero_title) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label required" for="hero_body">Brand Introduction Lead Copy</label>
                        <textarea id="hero_body" name="hero_body" rows="2" class="form-control" required>{{ old('hero_body', $studio->hero_body) }}</textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="card mb-4" data-cms-section="03-featured-products">
            <div class="card-header"><h3 class="card-title">03 · Featured Products Showcase (#range)</h3></div>
            <div class="card-body row g-3">
                <div class="col-md-6"><label class="form-label">Showcase Eyebrow</label><input type="text" name="page_copy[home_range_eyebrow]" class="form-control" value="{{ old('page_copy.home_range_eyebrow', $studio->page_copy['home_range_eyebrow'] ?? 'Discover Our Products') }}"></div>
                <div class="col-md-6"><label class="form-label">Primary Catalogue Button Label</label><input type="text" name="page_copy[home_explore]" class="form-control" value="{{ old('page_copy.home_explore', $studio->page_copy['home_explore'] ?? 'Full product catalogue') }}"></div>
            </div>
        </div>

        <div class="card mb-4" data-cms-section="04-manufacturing-origin">
            <div class="card-header"><h3 class="card-title">04 · Manufacturing Process &amp; Quality Story (#origin)</h3></div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required" for="intro">Manufacturing &amp; Quality Lead</label><textarea id="intro" name="intro" rows="2" class="form-control" required>{{ old('intro', $studio->intro) }}</textarea></div>
                <div class="row g-2 mb-3">
                    @foreach ($pillars as $i => $pillar)
                        <div class="col-md-4"><input type="text" class="form-control form-control-sm mb-1" name="origin_pillars[{{ $i }}][title]" value="{{ $pillar['title'] ?? '' }}"><textarea class="form-control form-control-sm" rows="2" name="origin_pillars[{{ $i }}][body]">{{ $pillar['body'] ?? '' }}</textarea></div>
                    @endforeach
                </div>
                <x-admin.media-upload name="filling_image" label="Manufacturing Illustration" :current-url="$studio->page_copy['home_filling_image'] ?? asset('liquid/filling.webp')" alt-name="filling_image_alt" dimensions="960 × 640 px" />
            </div>
        </div>

        <div class="card mb-4" data-cms-section="05-moments-benefits">
            <div class="card-header"><h3 class="card-title">05 · Product Benefits &amp; Occasions (#moments)</h3></div>
            <div class="card-body row g-3">
                <div class="col-md-4"><label class="form-label">Eyebrow</label><input type="text" name="page_copy[moments_eyebrow]" class="form-control" value="{{ old('page_copy.moments_eyebrow', $studio->page_copy['moments_eyebrow'] ?? 'Everyday Occasions') }}"></div>
                <div class="col-md-8"><label class="form-label">Lead Copy</label><input type="text" name="page_copy[moments_lead]" class="form-control" value="{{ old('page_copy.moments_lead', $studio->page_copy['moments_lead'] ?? 'Formatted for the moments people reach for refreshment.') }}"></div>
            </div>
        </div>

        <div class="card mb-4" data-cms-section="06-dealership-cta">
            <div class="card-header"><h3 class="card-title">06 · Dealership &amp; Contact CTA (#partnerships)</h3></div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label required" for="cta_title">CTA Heading</label><input type="text" id="cta_title" name="cta_title" class="form-control" value="{{ old('cta_title', $studio->cta_title) }}" required></div>
                    <div class="col-md-6"><label class="form-label required" for="cta_label">Button Label</label><input type="text" id="cta_label" name="cta_label" class="form-control" value="{{ old('cta_label', $studio->cta_label) }}" required></div>
                    <div class="col-12"><label class="form-label required" for="cta_body">CTA Description</label><textarea id="cta_body" name="cta_body" rows="2" class="form-control" required>{{ old('cta_body', $studio->cta_body) }}</textarea></div>
                </div>
                <x-admin.media-upload name="delivery_image" label="Distribution Artwork" :current-url="$studio->page_copy['home_delivery_image'] ?? asset('liquid/delivery.webp')" alt-name="delivery_image_alt" dimensions="960 × 640 px" />
            </div>
        </div>

        <div class="card mb-4" data-cms-section="07-seo-publishing">
            <div class="card-header"><h3 class="card-title">07 · Home Page SEO Metadata &amp; Publishing</h3></div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label" for="seo_title">Meta Title</label><input type="text" id="seo_title" name="seo_title" class="form-control" value="{{ old('seo_title', $studio->seo_title) }}"></div>
                    <div class="col-md-6"><label class="form-label" for="seo_description">Meta Description</label><input type="text" id="seo_description" name="seo_description" class="form-control" value="{{ old('seo_description', $studio->seo_description) }}"></div>
                </div>
                <x-admin.media-upload name="og_image" label="Open Graph Image" :current-url="$seo->og_image_path ? Storage::disk('public')->url($seo->og_image_path) : null" alt-name="og_image_alt" dimensions="1200 × 630 px" />
                <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary">
                    <span class="text-muted fs-8">Updated: {{ $studio->updated_at?->format('d M Y H:i') ?? 'Initial' }}</span>
                    <div class="d-flex gap-2">
                        <button type="submit" name="publish_action" value="draft" class="btn btn-light-warning">Save Draft</button>
                        <button type="submit" name="publish_action" value="publish" class="btn btn-primary">Save &amp; Publish Home Page</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
