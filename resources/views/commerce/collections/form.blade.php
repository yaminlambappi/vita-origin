@extends('layouts.base')
@section('title', $collection->exists ? 'Edit collection' : 'New collection')

@php
    $breadcrumb = [['title' => 'Catalog'], ['title' => 'Collections', 'url' => route('collections.index')], ['title' => $collection->exists ? 'Edit' : 'New']];
    $selected = collect(old('products', $collection->exists ? $collection->products->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
@endphp

@section('content')
    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <x-alert />
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ $collection->exists ? route('collections.update', $collection) : route('collections.store') }}">
                        @csrf
                        @if ($collection->exists) @method('PUT') @endif
                        <div class="row">
                            <div class="col-md-6 mb-5">
                                <label class="form-label required" for="name">Name</label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $collection->name) }}" maxlength="160" required>
                                @include('admin.partials.field-error', ['name' => 'name'])
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="slug">Slug</label>
                                <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $collection->slug) }}" maxlength="180" placeholder="generated from the name">
                                @include('admin.partials.field-error', ['name' => 'slug'])
                            </div>
                            <div class="col-12 mb-5">
                                <label class="form-label" for="description">Description</label>
                                <textarea name="description" id="description" rows="3" class="form-control">{{ old('description', $collection->description) }}</textarea>
                            </div>
                            <div class="col-12 mb-5">
                                <label class="form-label" for="products">Products</label>
                                <select name="products[]" id="products" class="form-select select2" multiple data-placeholder="Choose products">
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected($selected->contains($product->id))>{{ $product->name }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Only published products are shown on the storefront.</div>
                            </div>
                            <div class="col-md-4 mb-5">
                                <label class="form-label" for="sort_order">Sort order</label>
                                <input type="number" name="sort_order" id="sort_order" class="form-control" min="0" value="{{ old('sort_order', $collection->sort_order ?? 0) }}">
                            </div>
                            <div class="col-md-4 mb-5 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published" @checked(old('is_published', $collection->is_published))>
                                    <label class="form-check-label" for="is_published">Published</label>
                                </div>
                            </div>
                            <div class="col-md-4 mb-5 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured" @checked(old('is_featured', $collection->is_featured))>
                                    <label class="form-check-label" for="is_featured">Show on homepage</label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="meta_title">SEO title</label>
                                <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title', $collection->meta_title) }}" maxlength="180">
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="meta_description">SEO description</label>
                                <input type="text" name="meta_description" id="meta_description" class="form-control" value="{{ old('meta_description', $collection->meta_description) }}" maxlength="320">
                            </div>
                        </div>
                        <button class="btn btn-primary">{{ $collection->exists ? 'Save changes' : 'Create collection' }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
