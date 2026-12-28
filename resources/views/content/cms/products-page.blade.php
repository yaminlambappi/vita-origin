@extends('layouts.base')
@section('title', 'Manage Website — Products Page')
@php
    $breadcrumb = [['title' => 'Manage Website'], ['title' => 'Products Page']];
    $copy = $studio->page_copy ?? [];
@endphp
@section('actions')
    <div class="d-flex gap-2">
        <a href="{{ route('storefront.products.index') }}" target="_blank" class="btn btn-sm btn-light-info"><i class="fa-solid fa-eye me-1"></i> View Catalogue</a>
        <a href="{{ route('services.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i> New Product Page</a>
    </div>
@endsection
@section('content')
    <x-alert />
    <form method="POST" action="{{ route('cms.products-page.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">01 · Product Catalogue Hero Banner</h3><span class="badge badge-light-primary">Section 01</span></div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label">Catalogue Heading</label><input type="text" name="page_copy[services_heading]" class="form-control" value="{{ old('page_copy.services_heading', $copy['services_heading'] ?? 'Our products') }}"></div>
                    <div class="col-md-6"><label class="form-label">Primary Enquiry CTA Label</label><input type="text" name="page_copy[services_cta]" class="form-control" value="{{ old('page_copy.services_cta', $copy['services_cta'] ?? 'Request a price list') }}"></div>
                    <div class="col-12"><label class="form-label">Catalogue Lead Copy</label><textarea name="page_copy[services_lead]" rows="2" class="form-control">{{ old('page_copy.services_lead', $copy['services_lead'] ?? 'Explore our packaged drinking water, electrolyte drinks, and fruit juices.') }}</textarea></div>
                </div>
                <x-admin.media-upload name="directory_image" label="Catalogue Hero Artwork" :current-url="$copy['services_directory_image'] ?? \App\Services\Content\HomeHeroImages::url('water')" alt-name="directory_image_alt" dimensions="1200 × 800 px" />
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">02 · Beverage Family Sections</h3><span class="badge badge-light-primary">Section 02</span></div>
            <div class="card-body">
                @foreach ($categories as $cat)
                    <div class="border rounded p-2 mb-2 row g-2 align-items-center">
                        <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="categories[{{ $cat->id }}][name]" value="{{ $cat->name }}" required></div>
                        <div class="col-md-6"><input type="text" class="form-control form-control-sm" name="categories[{{ $cat->id }}][summary]" value="{{ $cat->summary }}"></div>
                        <div class="col-md-1"><input type="number" class="form-control form-control-sm" name="categories[{{ $cat->id }}][sort_order]" value="{{ $cat->sort_order }}"></div>
                        <div class="col-md-2"><label class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="categories[{{ $cat->id }}][is_published]" value="1" @checked($cat->is_published)><span class="form-check-label fs-8">Active ({{ $cat->services_count }})</span></label></div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">03 · Dedicated Product Pages ({{ $services->count() }})</h3><a href="{{ route('services.index') }}" class="btn btn-xs btn-light-primary">Manage All →</a></div>
            <div class="card-body py-2 table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Product</th><th>Family</th><th>URL</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @foreach ($services as $srv)
                            <tr>
                                <td class="fw-bold">{{ $srv->name }}</td>
                                <td>{{ $srv->category?->name }}</td>
                                <td><code>/products/{{ $srv->slug }}</code></td>
                                <td><span class="badge badge-light-{{ $srv->is_published ? 'success' : 'secondary' }}">{{ $srv->is_published ? 'Published' : 'Draft' }}</span></td>
                                <td class="text-end"><a href="{{ route('services.edit', $srv) }}" class="btn btn-xs btn-light-primary">Edit Page</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">04 · Products Page SEO Metadata</h3></div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label">SEO Title</label><input type="text" name="page_copy[services_seo_title]" class="form-control" value="{{ old('page_copy.services_seo_title', $copy['services_seo_title'] ?? 'Products | Vita-Origin') }}"></div>
                    <div class="col-md-6"><label class="form-label">SEO Description</label><input type="text" name="page_copy[services_seo_description]" class="form-control" value="{{ old('page_copy.services_seo_description', $copy['services_seo_description'] ?? 'Explore packaged drinking water, electrolyte drinks, and fruit juices.') }}"></div>
                </div>
                <button type="submit" class="btn btn-primary">Save &amp; Publish Products Page</button>
            </div>
        </div>
    </form>
@endsection
