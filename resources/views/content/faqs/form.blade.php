@extends('layouts.base')
@section('title', $faq->exists ? 'Edit FAQ' : 'New FAQ')

@php
    $breadcrumb = [['title' => 'Content'], ['title' => 'FAQs', 'url' => route('faqs.index')], ['title' => $faq->exists ? 'Edit' : 'New']];
@endphp

@section('content')
    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <x-alert />
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ $faq->exists ? route('faqs.update', $faq) : route('faqs.store') }}">
                        @csrf
                        @if ($faq->exists) @method('PUT') @endif
                        <div class="mb-5">
                            <label class="form-label required" for="question">Question</label>
                            <input type="text" name="question" id="question" class="form-control" value="{{ old('question', $faq->question) }}" maxlength="255" required>
                            @include('admin.partials.field-error', ['name' => 'question'])
                        </div>
                        <div class="mb-5">
                            <label class="form-label required" for="answer">Answer</label>
                            <textarea name="answer" id="answer" rows="6" class="form-control" required>{{ old('answer', $faq->answer) }}</textarea>
                            @include('admin.partials.markdown-help')
                            @include('admin.partials.field-error', ['name' => 'answer'])
                        </div>
                        <div class="row">
                            <div class="col-md-5 mb-5">
                                <label class="form-label" for="group">Group</label>
                                <select name="group" id="group" class="form-select">
                                    @foreach (\App\Models\Faq::GROUPS as $value => $label)
                                        <option value="{{ $value }}" @selected(old('group', $faq->group) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-5">
                                <label class="form-label" for="sort_order">Order</label>
                                <input type="number" name="sort_order" id="sort_order" class="form-control" min="0" value="{{ old('sort_order', $faq->sort_order ?? 0) }}">
                            </div>
                            <div class="col-md-4 mb-5 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published" @checked(old('is_published', $faq->is_published))>
                                    <label class="form-check-label" for="is_published">Published</label>
                                </div>
                            </div>
                        </div>
                        <button class="btn btn-primary">Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
