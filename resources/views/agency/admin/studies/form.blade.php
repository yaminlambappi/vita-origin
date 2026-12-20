@extends('layouts.base')
@section('title', $study->exists ? 'Edit study' : 'New study')
@php $breadcrumb = [['title' => 'Studio Studies', 'url' => route('studio-studies.index')], ['title' => $study->exists ? 'Edit' : 'New']]; @endphp

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <div class="card">
        <div class="card-body">
            <form method="post" enctype="multipart/form-data" action="{{ $study->exists ? route('studio-studies.update', $study) : route('studio-studies.store') }}" id="studio-study-form">
                @csrf
                @if ($study->exists) @method('PUT') @endif

                <div class="row g-8">
                    <div class="col-lg-7">
                        <div class="mb-5">
                            <label class="form-label" for="title">Title</label>
                            <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" maxlength="1500" value="{{ old('title', $study->title) }}">
                            <div class="form-text">Leave blank to use the title of the linked film or profile.</div>
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="caption">Caption</label>
                            <textarea class="form-control @error('caption') is-invalid @enderror" id="caption" name="caption" maxlength="1500" rows="2">{{ old('caption', $study->caption) }}</textarea>
                            @error('caption')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="alt_text">Image description</label>
                            <input class="form-control @error('alt_text') is-invalid @enderror" id="alt_text" name="alt_text" maxlength="255" value="{{ old('alt_text', $study->alt_text) }}" aria-describedby="alt-help">
                            <div id="alt-help" class="form-text">Describe what the image shows for screen reader users. Leave blank for decorative artwork.</div>
                            @error('alt_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row align-items-end">
                            <div class="col-sm-6 mb-5">
                                <label class="form-label" for="sort_order">Display order</label>
                                <input class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" type="number" name="sort_order" min="0" max="100000" value="{{ old('sort_order', $study->sort_order) }}" required>
                                @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6 mb-5">
                                <input type="hidden" name="is_published" value="0">
                                <label class="form-check py-2">
                                    <input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $study->is_published))>
                                    <span class="form-check-label">Published</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        @if ($preview)
                            <figure class="mb-5">
                                <img class="img-fluid rounded" src="{{ $preview }}" alt="{{ $study->alt_text }}">
                                <figcaption class="form-text">Current image</figcaption>
                            </figure>
                        @endif
                        <div class="mb-5">
                            <label class="form-label" for="image_source">Image source</label>
                            <select class="form-select @error('image_source') is-invalid @enderror" id="image_source" name="image_source" required>
                                @foreach ($sources as $value => $label)
                                    <option value="{{ $value }}" @selected(old('image_source', $study->image_source) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('image_source')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div data-study-image-fields>
                            <div class="mb-4">
                                <label class="form-label" for="image">Upload an image</label>
                                <input class="form-control @error('image') is-invalid @enderror" id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" aria-describedby="image-help">
                                <div id="image-help" class="form-text">JPEG, PNG, WebP, or GIF up to 8 MB.</div>
                                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-5">
                                <label class="form-label" for="image_url">Or enter an image URL</label>
                                <input class="form-control @error('image_url') is-invalid @enderror" id="image_url" name="image_url" maxlength="1500" value="{{ old('image_url', $study->image_url) }}" placeholder="/img/studies/harmonic-knot-640.webp">
                                @error('image_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <x-admin.form-actions save-label="Save study" :delete-form="$study->exists ? 'delete-study' : null" delete-label="Delete study" class="border-top pt-5">
                    <a class="btn btn-light" href="{{ route('studio-studies.index') }}">Back to studies</a>
                </x-admin.form-actions>
            </form>
            @if ($study->exists)
                <form method="post" id="delete-study" action="{{ route('studio-studies.destroy', $study) }}" onsubmit="return confirm('Delete this studio study?')">
                    @csrf @method('DELETE')
                </form>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const studySource = document.querySelector('#image_source');
        const studyImageFields = document.querySelector('[data-study-image-fields]');
        function showStudyImageFields() {
            studyImageFields.hidden = studySource.value !== 'image';
        }
        studySource.addEventListener('change', showStudyImageFields);
        showStudyImageFields();
    </script>
@endpush
