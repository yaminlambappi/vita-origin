@extends('layouts.base')
@section('title', $page->exists ? 'Edit page' : 'New page')

@php
    $breadcrumb = [['title' => 'Content'], ['title' => 'Pages', 'url' => route('pages.index')], ['title' => $page->exists ? 'Edit' : 'New']];
@endphp

@section('content')
    <x-alert />
    <form method="POST" action="{{ $page->exists ? route('pages.update', $page) : route('pages.store') }}">
        @csrf
        @if ($page->exists) @method('PUT') @endif
        <div class="row g-5">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label required" for="title">Title</label>
                            <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $page->title) }}" maxlength="180" required>
                            @include('admin.partials.field-error', ['name' => 'title'])
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="summary">Summary</label>
                            <input type="text" name="summary" id="summary" class="form-control" value="{{ old('summary', $page->summary) }}" maxlength="320" placeholder="Short introduction shown under the title">
                        </div>
                        <div>
                            <label class="form-label" for="body">Content</label>
                            <textarea name="body" id="body" rows="24" class="form-control font-monospace fs-7">{{ old('body', $page->body) }}</textarea>
                            @include('admin.partials.markdown-help')
                            @include('admin.partials.field-error', ['name' => 'body'])
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card mb-5">
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label" for="slug">Slug</label>
                            <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $page->slug) }}" maxlength="180" placeholder="generated from the title">
                            <div class="form-text">Reserved slugs ({{ implode(', ', \App\Models\Page::ROOT_SLUGS) }}) are served at the site root, e.g. /about.</div>
                            @include('admin.partials.field-error', ['name' => 'slug'])
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="footer_group">Footer group</label>
                            <select name="footer_group" id="footer_group" class="form-select">
                                <option value="">Not in footer</option>
                                @foreach (\App\Models\Page::FOOTER_GROUPS as $value => $label)
                                    <option value="{{ $value }}" @selected(old('footer_group', $page->footer_group) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="sort_order">Sort order</label>
                            <input type="number" name="sort_order" id="sort_order" class="form-control" min="0" value="{{ old('sort_order', $page->sort_order ?? 0) }}">
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published" @checked(old('is_published', $page->is_published))>
                            <label class="form-check-label" for="is_published">Published</label>
                        </div>
                    </div>
                </div>
                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">SEO</h3></div>
                    <div class="card-body">
                        <label class="form-label" for="meta_title">SEO title</label>
                        <input type="text" name="meta_title" id="meta_title" class="form-control mb-4" value="{{ old('meta_title', $page->meta_title) }}" maxlength="180">
                        <label class="form-label" for="meta_description">SEO description</label>
                        <textarea name="meta_description" id="meta_description" rows="3" class="form-control" maxlength="320">{{ old('meta_description', $page->meta_description) }}</textarea>
                    </div>
                </div>
                <button class="btn btn-primary w-100">{{ $page->exists ? 'Save changes' : 'Create page' }}</button>
            </div>
        </div>
    </form>
@endsection
