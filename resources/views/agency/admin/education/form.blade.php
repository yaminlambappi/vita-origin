@extends('layouts.base')
@section('title', $item->exists ? 'Edit education' : 'New education')
@php $breadcrumb = [['title' => 'Education', 'url' => route('educations.index')], ['title' => $item->exists ? 'Edit' : 'New']]; @endphp
@section('content')
    <div class="col-lg-8 offset-lg-2"><x-alert /><div class="card"><div class="card-body">
        <form method="POST" action="{{ $item->exists ? route('educations.update', $item) : route('educations.store') }}">
            @csrf @if ($item->exists) @method('PUT') @endif
            <div class="mb-3"><label class="form-label">Degree</label><input class="form-control" name="degree" value="{{ old('degree', $item->degree) }}" required></div>
            <div class="mb-3"><label class="form-label">Institution</label><input class="form-control" name="institution" value="{{ old('institution', $item->institution) }}" required></div>
            <div class="mb-3"><label class="form-label">Period</label><input class="form-control" name="period" value="{{ old('period', $item->period) }}"></div>
            <div class="mb-3"><label class="form-label">Details</label><textarea class="form-control" name="details" rows="3">{{ old('details', $item->details) }}</textarea></div>
            <div class="mb-3"><label class="form-label">Order</label><input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $item->sort_order ?? 0) }}"></div>
            <label class="form-check mb-4"><input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published))> Published</label>
            <x-admin.form-actions :delete-form="$item->exists ? 'delete-education' : null" />
        </form>
        @if ($item->exists)
            <form method="POST" id="delete-education" action="{{ route('educations.destroy', $item) }}">@csrf @method('DELETE')</form>
        @endif
    </div></div></div>
@endsection
