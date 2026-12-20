@extends('layouts.base')
@section('title', $item->exists ? 'Edit experience' : 'New experience')
@php $breadcrumb = [['title' => 'Experience', 'url' => route('work-experiences.index')], ['title' => 'Edit']]; @endphp
@section('content')
    <div class="col-lg-8 offset-lg-2"><x-alert /><div class="card"><div class="card-body">
        <form method="POST" action="{{ $item->exists ? route('work-experiences.update', $item) : route('work-experiences.store') }}">
            @csrf @if ($item->exists) @method('PUT') @endif
            <div class="mb-3"><label class="form-label">Company</label><input class="form-control" name="company" value="{{ old('company', $item->company) }}" required></div>
            <div class="mb-3"><label class="form-label">Position</label><input class="form-control" name="position" value="{{ old('position', $item->position) }}" required></div>
            <div class="mb-3"><label class="form-label">Type</label><select class="form-select" name="employment_type">@foreach (\App\Models\WorkExperience::TYPES as $value => $label)<option value="{{ $value }}" @selected(old('employment_type', $item->employment_type) === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Start</label><input type="date" class="form-control" name="started_on" value="{{ old('started_on', optional($item->started_on)->format('Y-m-d')) }}" required></div><div class="col-md-6 mb-3"><label class="form-label">End</label><input type="date" class="form-control" name="ended_on" value="{{ old('ended_on', optional($item->ended_on)->format('Y-m-d')) }}"></div></div>
            <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_current" value="1" @checked(old('is_current', $item->is_current))> Current role</label>
            <div class="mb-3"><label class="form-label">Responsibilities</label><textarea class="form-control" name="responsibilities" rows="4">{{ old('responsibilities', $item->responsibilities) }}</textarea></div>
            <div class="mb-3"><label class="form-label">Technologies, comma separated</label><input class="form-control" name="technologies" value="{{ old('technologies', implode(', ', $item->technologies ?? [])) }}"></div>
            <div class="mb-3"><label class="form-label">Achievements</label><textarea class="form-control" name="achievements" rows="3">{{ old('achievements', $item->achievements) }}</textarea></div>
            <div class="mb-3"><label class="form-label">Order</label><input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $item->sort_order ?? 0) }}"></div>
            <label class="form-check mb-4"><input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published))> Published</label>
            <x-admin.form-actions :delete-form="$item->exists ? 'delete-experience' : null" />
        </form>
        @if ($item->exists)
            <form method="POST" id="delete-experience" action="{{ route('work-experiences.destroy', $item) }}" onsubmit="return confirm('Delete this role?')">@csrf @method('DELETE')</form>
        @endif
    </div></div></div>
@endsection
