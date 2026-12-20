@extends('layouts.base')
@section('title', $skill->exists ? 'Edit skill' : 'New skill')
@php $breadcrumb = [['title' => 'Skills', 'url' => route('portfolio-skills.index')], ['title' => $skill->exists ? 'Edit' : 'New']]; @endphp
@section('content')
    <div class="col-lg-8 offset-lg-2"><x-alert /><div class="card"><div class="card-body">
        <form method="POST" action="{{ $skill->exists ? route('portfolio-skills.update', $skill) : route('portfolio-skills.store') }}">
            @csrf @if ($skill->exists) @method('PUT') @endif
            <div class="mb-3"><label class="form-label">Category</label><input class="form-control" name="category" value="{{ old('category', $skill->category) }}" required></div>
            <div class="mb-3"><label class="form-label">Skill</label><input class="form-control" name="name" value="{{ old('name', $skill->name) }}" required></div>
            <div class="mb-3"><label class="form-label">Proficiency label</label><input class="form-control" name="proficiency_label" value="{{ old('proficiency_label', $skill->proficiency_label) }}"></div>
            <div class="mb-3"><label class="form-label">Description</label><input class="form-control" name="description" value="{{ old('description', $skill->description) }}"></div>
            <div class="mb-3"><label class="form-label">Order</label><input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $skill->sort_order ?? 0) }}"></div>
            <label class="form-check mb-4"><input class="form-check-input" type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $skill->is_visible ?? true))> Visible</label>
            <x-admin.form-actions :delete-form="$skill->exists ? 'delete-skill' : null" />
        </form>
        @if ($skill->exists)
            <form method="POST" id="delete-skill" action="{{ route('portfolio-skills.destroy', $skill) }}">@csrf @method('DELETE')</form>
        @endif
    </div></div></div>
@endsection
