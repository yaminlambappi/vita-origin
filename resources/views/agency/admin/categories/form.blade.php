@extends('layouts.base')
@section('title', $category->exists ? 'Edit category' : 'New category')
@php $breadcrumb = [['title' => 'Service categories', 'url' => route('service-categories.index')], ['title' => $category->exists ? 'Edit' : 'New']]; @endphp
@section('content')
    <div class="col-lg-8 offset-lg-2"><x-alert /><div class="card"><div class="card-body">
        <form method="POST" action="{{ $category->exists ? route('service-categories.update', $category) : route('service-categories.store') }}">
            @csrf @if ($category->exists) @method('PUT') @endif
            <div class="mb-4"><label class="form-label">Name</label><input class="form-control" name="name" value="{{ old('name', $category->name) }}" required></div>
            @if ($category->exists)
                <div class="mb-4"><label class="form-label">Slug</label><input class="form-control" name="slug" value="{{ old('slug', $category->slug) }}" required></div>
            @endif
            <div class="mb-4"><label class="form-label">Summary</label><input class="form-control" name="summary" value="{{ old('summary', $category->summary) }}"></div>
            <div class="mb-4"><label class="form-label">Order</label><input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}"></div>
            <label class="form-check mb-4"><input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $category->is_published ?? true))> Published</label>
            <x-admin.form-actions :delete-form="$category->exists ? 'delete-category' : null" />
        </form>
        @if ($category->exists)
            <form method="POST" id="delete-category" action="{{ route('service-categories.destroy', $category) }}" onsubmit="return confirm('Delete this category and its services?')">@csrf @method('DELETE')</form>
        @endif
    </div></div></div>
@endsection
