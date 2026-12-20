@extends('layouts.base')
@section('title', $bundle->exists ? 'Edit bundle' : 'New bundle')

@php
    $breadcrumb = [['title' => 'Catalog'], ['title' => 'Bundles', 'url' => route('bundles.index')], ['title' => $bundle->exists ? 'Edit' : 'New']];
    $selected = collect(old('products', $bundle->exists ? $bundle->products->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
@endphp

@section('content')
    <x-alert />
    <form method="POST" action="{{ $bundle->exists ? route('bundles.update', $bundle) : route('bundles.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($bundle->exists) @method('PUT') @endif
        <div class="row g-5">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-5">
                                <label class="form-label required" for="name">Name</label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $bundle->name) }}" maxlength="160" required>
                                @include('admin.partials.field-error', ['name' => 'name'])
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="slug">Slug</label>
                                <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $bundle->slug) }}" maxlength="180" placeholder="generated from the name">
                                @include('admin.partials.field-error', ['name' => 'slug'])
                            </div>
                            <div class="col-12 mb-5">
                                <label class="form-label" for="tagline">Tagline</label>
                                <input type="text" name="tagline" id="tagline" class="form-control" value="{{ old('tagline', $bundle->tagline) }}" maxlength="255">
                            </div>
                            <div class="col-12 mb-5">
                                <label class="form-label required" for="products">Included products</label>
                                <select name="products[]" id="products" class="form-select select2" multiple data-placeholder="Choose at least two products">
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected($selected->contains($product->id))>{{ $product->name }} ({{ $product->formattedPrice() }})</option>
                                    @endforeach
                                </select>
                                @include('admin.partials.field-error', ['name' => 'products'])
                            </div>
                            <div class="col-12 mb-5">
                                <label class="form-label" for="description">Description</label>
                                <textarea name="description" id="description" rows="10" class="form-control">{{ old('description', $bundle->description) }}</textarea>
                                @include('admin.partials.markdown-help')
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="meta_title">SEO title</label>
                                <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title', $bundle->meta_title) }}" maxlength="180">
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="meta_description">SEO description</label>
                                <input type="text" name="meta_description" id="meta_description" class="form-control" value="{{ old('meta_description', $bundle->meta_description) }}" maxlength="320">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card mb-5">
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label required" for="price">Bundle price ({{ store_currency() }})</label>
                            <input type="number" step="0.01" min="0" name="price" id="price" class="form-control" value="{{ old('price', \App\Support\Money::toDecimal($bundle->price_cents)) }}">
                            <div class="form-text">Customers see the combined individual price and the saving.</div>
                            @include('admin.partials.field-error', ['name' => 'price'])
                        </div>
                        <div class="mb-5">
                            <label class="form-label required" for="status">Status</label>
                            <select name="status" id="status" class="form-select">
                                @foreach ($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $bundle->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="published_at">Publish date</label>
                            <input type="datetime-local" name="published_at" id="published_at" class="form-control" value="{{ old('published_at', $bundle->published_at?->format('Y-m-d\TH:i')) }}">
                            @include('admin.partials.field-error', ['name' => 'published_at'])
                        </div>
                        <div class="form-check form-switch mb-5">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1" @checked(old('is_featured', $bundle->is_featured))>
                            <label class="form-check-label" for="is_featured">Featured</label>
                        </div>
                        <div>
                            <label class="form-label" for="sort_order">Sort order</label>
                            <input type="number" name="sort_order" id="sort_order" class="form-control" min="0" value="{{ old('sort_order', $bundle->sort_order ?? 0) }}">
                        </div>
                    </div>
                </div>
                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">Gumroad</h3></div>
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label" for="gumroad_url">Gumroad bundle URL</label>
                            <input type="url" name="gumroad_url" id="gumroad_url" class="form-control" value="{{ old('gumroad_url', $bundle->gumroad_url) }}" placeholder="https://yourname.gumroad.com/l/bundle">
                            @include('admin.partials.field-error', ['name' => 'gumroad_url'])
                        </div>
                        <div>
                            <label class="form-label" for="gumroad_product_id">Gumroad product ID</label>
                            <input type="text" name="gumroad_product_id" id="gumroad_product_id" class="form-control" value="{{ old('gumroad_product_id', $bundle->gumroad_product_id) }}" maxlength="100">
                            @include('admin.partials.field-error', ['name' => 'gumroad_product_id'])
                        </div>
                    </div>
                </div>
                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">Image</h3></div>
                    <div class="card-body">
                        @if ($bundle->exists && ($image = $bundle->imageUrl()))
                            <img src="{{ $image }}" alt="" class="rounded border w-100 mb-3">
                        @endif
                        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp" aria-label="Bundle image">
                        @include('admin.partials.field-error', ['name' => 'image'])
                    </div>
                </div>
                <button class="btn btn-primary w-100">{{ $bundle->exists ? 'Save changes' : 'Create bundle' }}</button>
            </div>
        </div>
    </form>
@endsection
