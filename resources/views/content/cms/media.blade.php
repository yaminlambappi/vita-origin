@extends('layouts.base')
@section('title', 'Manage Website — Media Library')
@php $breadcrumb = [['title' => '02 — Manage Website'], ['title' => 'Media Library']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Upload Media Asset</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('cms.media.store') }}" enctype="multipart/form-data">
                        @csrf
                        <x-admin.media-upload name="file" label="Select Image, Video, or Document" accept="image/*,video/mp4,video/webm,application/pdf" dimensions="Max 20 MB" />
                        <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Alt Text</label><input type="text" name="alt_text" class="form-control form-control-sm"></div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-select form-select-sm">
                                <option value="product">Product Photography</option>
                                <option value="page">Website Page Artwork</option>
                                <option value="brand">Brand Assets</option>
                                <option value="video">Video</option>
                                <option value="document">Document</option>
                                <option value="general">General</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Upload to Media Library</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Media Assets ({{ $assets->total() }})</h3>
                    <form method="GET" class="d-flex gap-2">
                        <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            @foreach (['product' => 'Product', 'page' => 'Page', 'brand' => 'Brand', 'video' => 'Video', 'document' => 'Document', 'general' => 'General'] as $k => $v)
                                <option value="{{ $k }}" @selected(request('category') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search…">
                        <button class="btn btn-sm btn-light-primary">Filter</button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @forelse ($assets as $asset)
                            <div class="col-md-6">
                                <div class="border rounded p-2 h-100">
                                    <div class="d-flex gap-2 align-items-center mb-2">
                                        <img src="{{ $asset->url() }}" alt="{{ $asset->alt_text }}" class="rounded" style="width:56px;height:56px;object-fit:contain;background:#071626;padding:3px">
                                        <div class="flex-grow-1 overflow-hidden">
                                            <div class="fw-bold text-truncate">{{ $asset->title }}</div>
                                            <div class="text-muted fs-8">{{ strtoupper($asset->category) }} · {{ number_format($asset->size / 1024, 1) }} KB</div>
                                            @if ($asset->isInUse())<span class="badge badge-light-success fs-9">In Use (Protected)</span>@endif
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('cms.media.update', $asset) }}">
                                        @csrf @method('PUT')
                                        <input type="text" name="title" value="{{ $asset->title }}" class="form-control form-control-sm mb-1" required>
                                        <input type="text" name="alt_text" value="{{ $asset->alt_text }}" class="form-control form-control-sm mb-1" placeholder="Alt text">
                                        <input type="hidden" name="category" value="{{ $asset->category }}">
                                        <div class="d-flex justify-content-between mt-1">
                                            <button type="submit" class="btn btn-xs btn-light-primary">Update</button>
                                            @if (! $asset->isInUse())<button type="submit" form="del-media-{{ $asset->id }}" class="btn btn-xs btn-light-danger">Delete</button>@endif
                                        </div>
                                    </form>
                                    @if (! $asset->isInUse())<form id="del-media-{{ $asset->id }}" method="POST" action="{{ route('cms.media.destroy', $asset) }}">@csrf @method('DELETE')</form>@endif
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-muted text-center py-4">No media assets match your filter.</div>
                        @endforelse
                    </div>
                    <div class="mt-3">{{ $assets->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
