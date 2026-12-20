@extends('layouts.base')
@section('title', $category->exists ? 'Edit category' : 'New category')

@php
    $breadcrumb = [['title' => 'Catalog'], ['title' => 'Categories', 'url' => route('categories.index')], ['title' => $category->exists ? 'Edit' : 'New']];
@endphp

@section('content')
    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <x-alert />
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" enctype="multipart/form-data">
                        @csrf
                        @if ($category->exists) @method('PUT') @endif

                        <div class="row">
                            <div class="col-md-6 mb-5">
                                <label class="form-label required" for="name">Name</label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $category->name) }}" maxlength="120" required>
                                @include('admin.partials.field-error', ['name' => 'name'])
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="slug">Slug</label>
                                <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $category->slug) }}" maxlength="140" placeholder="generated from the name">
                                @include('admin.partials.field-error', ['name' => 'slug'])
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="parent_id">Parent category</label>
                                <select name="parent_id" id="parent_id" class="form-select">
                                    <option value="">None (top level)</option>
                                    @foreach ($parents as $parent)
                                        @continue($parent->id === $category->id)
                                        <option value="{{ $parent->id }}" @selected((int) old('parent_id', $category->parent_id) === $parent->id)>{{ $parent->name }}</option>
                                    @endforeach
                                </select>
                                @include('admin.partials.field-error', ['name' => 'parent_id'])
                            </div>
                            <div class="col-md-3 mb-5">
                                <label class="form-label" for="sort_order">Sort order</label>
                                <input type="number" name="sort_order" id="sort_order" class="form-control" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                            </div>
                            <div class="col-md-3 mb-5 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $category->is_active))>
                                    <label class="form-check-label" for="is_active">Visible</label>
                                </div>
                            </div>
                            <div class="col-12 mb-5">
                                <label class="form-label" for="description">Description</label>
                                <textarea name="description" id="description" rows="4" class="form-control">{{ old('description', $category->description) }}</textarea>
                                @include('admin.partials.markdown-help')
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="meta_title">SEO title</label>
                                <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title', $category->meta_title) }}" maxlength="180">
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="meta_description">SEO description</label>
                                <input type="text" name="meta_description" id="meta_description" class="form-control" value="{{ old('meta_description', $category->meta_description) }}" maxlength="320">
                            </div>
                            <div class="col-12 mb-5">
                                <label class="form-label" for="image">Image</label>
                                @if ($category->exists && ($image = $category->imageUrl()))
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <img src="{{ $image }}" alt="" class="rounded border" style="max-width: 240px">
                                        <label class="form-check"><input type="checkbox" class="form-check-input" name="remove_image" value="1"> <span class="form-check-label">Remove</span></label>
                                    </div>
                                @endif
                                <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp">
                                @include('admin.partials.field-error', ['name' => 'image'])
                            </div>
                        </div>
                        <button class="btn btn-primary">{{ $category->exists ? 'Save changes' : 'Create category' }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
