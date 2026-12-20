@extends('layouts.base')
@section('title', $post->exists ? 'Edit post' : 'New post')

@php
    $breadcrumb = [['title' => 'Content'], ['title' => 'Blog posts', 'url' => route('posts.index')], ['title' => $post->exists ? 'Edit' : 'New']];
@endphp

@section('content')
    <x-alert />
    <form method="POST" action="{{ $post->exists ? route('posts.update', $post) : route('posts.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($post->exists) @method('PUT') @endif
        <div class="row g-5">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label required" for="title">Title</label>
                            <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $post->title) }}" maxlength="200" required>
                            @include('admin.partials.field-error', ['name' => 'title'])
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="excerpt">Excerpt</label>
                            <textarea name="excerpt" id="excerpt" rows="2" class="form-control" maxlength="1000">{{ old('excerpt', $post->excerpt) }}</textarea>
                        </div>
                        <div>
                            <label class="form-label required" for="body">Body</label>
                            <textarea name="body" id="body" rows="24" class="form-control font-monospace fs-7">{{ old('body', $post->body) }}</textarea>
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
                            <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $post->slug) }}" maxlength="200" placeholder="generated from the title">
                            @include('admin.partials.field-error', ['name' => 'slug'])
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="status">Status</label>
                            <select name="status" id="status" class="form-select">
                                @foreach (\App\Models\Post::statuses() as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $post->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="published_at">Publish date</label>
                            <input type="datetime-local" name="published_at" id="published_at" class="form-control" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}">
                            @include('admin.partials.field-error', ['name' => 'published_at'])
                        </div>
                    </div>
                </div>
                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">Cover image</h3></div>
                    <div class="card-body">
                        @if ($post->exists && ($cover = $post->coverUrl()))
                            <img src="{{ $cover }}" alt="" class="rounded border w-100 mb-3">
                        @endif
                        <input type="file" name="cover" class="form-control" accept="image/jpeg,image/png,image/webp" aria-label="Cover image">
                        @include('admin.partials.field-error', ['name' => 'cover'])
                    </div>
                </div>
                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">SEO</h3></div>
                    <div class="card-body">
                        <label class="form-label" for="meta_title">SEO title</label>
                        <input type="text" name="meta_title" id="meta_title" class="form-control mb-4" value="{{ old('meta_title', $post->meta_title) }}" maxlength="180">
                        <label class="form-label" for="meta_description">SEO description</label>
                        <textarea name="meta_description" id="meta_description" rows="3" class="form-control" maxlength="320">{{ old('meta_description', $post->meta_description) }}</textarea>
                    </div>
                </div>
                <button class="btn btn-primary w-100">{{ $post->exists ? 'Save changes' : 'Create post' }}</button>
            </div>
        </div>
    </form>
@endsection
