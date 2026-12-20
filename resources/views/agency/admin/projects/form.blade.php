@extends('layouts.base')
@section('title', $project->exists ? 'Edit project' : 'New project')
@php $breadcrumb = [['title' => 'Projects', 'url' => route('portfolio-projects.index')], ['title' => 'Edit']]; @endphp
@section('content')
    <div class="col-lg-10 offset-lg-1"><x-alert /><div class="card"><div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ $project->exists ? route('portfolio-projects.update', $project) : route('portfolio-projects.store') }}">
            @csrf @if ($project->exists) @method('PUT') @endif
            <div class="mb-3"><label class="form-label">Title</label><input class="form-control" name="title" value="{{ old('title', $project->title) }}" required></div>
            <div class="mb-3"><label class="form-label">Slug</label><input class="form-control" name="slug" value="{{ old('slug', $project->slug) }}"></div>
            <div class="mb-3"><label class="form-label">Summary</label><textarea class="form-control" name="summary" rows="2" required>{{ old('summary', $project->summary) }}</textarea></div>
            @foreach (['problem' => 'Problem', 'solution' => 'Solution', 'implementation' => 'Technical implementation'] as $name => $label)
                <div class="mb-3"><label class="form-label">{{ $label }}</label><textarea class="form-control" name="{{ $name }}" rows="4">{{ old($name, $project->$name) }}</textarea></div>
            @endforeach
            <div class="mb-3"><label class="form-label">Stack, comma separated</label><input class="form-control" name="stack" value="{{ old('stack', implode(', ', $project->stack ?? [])) }}"></div>
            <div class="mb-3"><label class="form-label">Features, one per line</label><textarea class="form-control" name="features" rows="4">{{ old('features', implode("\n", $project->features ?? [])) }}</textarea></div>
            <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Live URL</label><input class="form-control" name="live_url" value="{{ old('live_url', $project->live_url) }}"></div><div class="col-md-6 mb-3"><label class="form-label">GitHub URL</label><input class="form-control" name="github_url" value="{{ old('github_url', $project->github_url) }}"></div></div>
            <div class="mb-3"><label class="form-label">Cover</label><input type="file" name="cover" class="form-control" accept="image/*"></div>
            <div class="mb-3"><label class="form-label">Gallery</label><input type="file" name="gallery[]" class="form-control" accept="image/*" multiple>
                @foreach ($project->gallery ?? [] as $path)
                    <label class="form-check mt-2"><input class="form-check-input" type="checkbox" name="keep_gallery[]" value="{{ $path }}" checked> Keep {{ basename($path) }}</label>
                @endforeach
            </div>
            <div class="mb-3"><label class="form-label">Order</label><input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $project->sort_order ?? 0) }}"></div>
            <label class="form-check me-4"><input class="form-check-input" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $project->is_featured))> Featured</label>
            <label class="form-check me-4"><input class="form-check-input" type="checkbox" name="is_private" value="1" @checked(old('is_private', $project->is_private))> Hide live and source links</label>
            <label class="form-check"><input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $project->is_published))> Published</label>
            <x-admin.form-actions :delete-form="$project->exists ? 'delete-project' : null" class="mt-4" />
        </form>
        @if ($project->exists)
            <form method="POST" id="delete-project" action="{{ route('portfolio-projects.destroy', $project) }}" onsubmit="return confirm('Delete this project?')">@csrf @method('DELETE')</form>
        @endif
    </div></div></div>
@endsection
