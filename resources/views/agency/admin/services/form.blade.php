@extends('layouts.base')
@section('title', $service->exists ? 'Edit service' : 'New service')
@php $breadcrumb = [['title' => 'Services', 'url' => route('services.index')], ['title' => $service->exists ? 'Edit' : 'New']]; @endphp
@section('content')
    <div class="col-lg-10 offset-lg-1"><x-alert /><div class="card"><div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}">
            @csrf @if ($service->exists) @method('PUT') @endif
            <div class="mb-4"><label class="form-label">Category</label>
                <select name="service_category_id" class="form-select" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('service_category_id', $service->service_category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-4"><label class="form-label">Name</label><input class="form-control" name="name" value="{{ old('name', $service->name) }}" required></div>
            <div class="mb-4"><label class="form-label">Slug</label><input class="form-control" name="slug" value="{{ old('slug', $service->slug) }}"></div>
            <div class="mb-4"><label class="form-label">Summary</label><textarea class="form-control" name="summary" rows="2" required>{{ old('summary', $service->summary) }}</textarea></div>
            <div class="mb-4"><label class="form-label">Description</label><textarea class="form-control" name="body" rows="8" required>{{ old('body', $service->body) }}</textarea></div>
            <div class="mb-4"><label class="form-label">Features, one per line</label><textarea class="form-control" name="features" rows="4">{{ old('features', implode("\n", $service->features ?? [])) }}</textarea></div>
            <div class="mb-4"><label class="form-label">Pricing note</label><textarea class="form-control" name="pricing_note" rows="3" required>{{ old('pricing_note', $service->pricing_note) }}</textarea></div>
            <h3 class="h6">FAQs</h3>
            @foreach (array_pad($service->faqs ?? [], 3, ['q' => '', 'a' => '']) as $faq)
                <div class="mb-2"><input class="form-control mb-2" name="faq_q[]" value="{{ $faq['q'] ?? '' }}" placeholder="Question"><textarea class="form-control" name="faq_a[]" rows="2" placeholder="Answer">{{ $faq['a'] ?? '' }}</textarea></div>
            @endforeach
            <x-admin.catalog-media-fields :items="$service->mediaItems()" :title="$service->name ?? 'Product'" :fallback-url="\App\Services\Content\HomeHeroImages::url($service->familySlug())" :fallback-label="($service->category?->name ?? 'Beverage') . ' studio bottle render'" />
            <div class="row">
                <div class="col-md-3 mb-4"><label class="form-label">Order</label><input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $service->sort_order ?? 0) }}"></div>
                <div class="col-md-3 mb-4 d-flex align-items-end"><label class="form-check"><input type="checkbox" class="form-check-input" name="is_published" value="1" @checked(old('is_published', $service->is_published))> Published</label></div>
            </div>
            <div class="mb-4"><label class="form-label">SEO title</label><input class="form-control" name="seo_title" value="{{ old('seo_title', $service->seo_title) }}"></div>
            <div class="mb-4"><label class="form-label">SEO description</label><textarea class="form-control" name="seo_description" rows="2">{{ old('seo_description', $service->seo_description) }}</textarea></div>
            <x-admin.form-actions save-label="Save service" :delete-form="$service->exists ? 'delete-service' : null" delete-label="Delete service" />
        </form>
        @if ($service->exists)
            <form id="delete-service" method="POST" action="{{ route('services.destroy', $service) }}" onsubmit="return confirm('Delete this service?')">@csrf @method('DELETE')</form>
        @endif
    </div></div></div>
@endsection
