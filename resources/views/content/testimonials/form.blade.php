@extends('layouts.base')
@section('title', $testimonial->exists ? 'Edit testimonial' : 'New testimonial')

@php
    $breadcrumb = [['title' => 'Content'], ['title' => 'Testimonials', 'url' => route('testimonials.index')], ['title' => $testimonial->exists ? 'Edit' : 'New']];
@endphp

@section('content')
    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <x-alert />
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ $testimonial->exists ? route('testimonials.update', $testimonial) : route('testimonials.store') }}">
                        @csrf
                        @if ($testimonial->exists) @method('PUT') @endif
                        <div class="mb-5">
                            <label class="form-label required" for="quote">Quote</label>
                            <textarea name="quote" id="quote" rows="4" class="form-control" maxlength="2000" required>{{ old('quote', $testimonial->quote) }}</textarea>
                            <div class="form-text">Use the customer's own words.</div>
                            @include('admin.partials.field-error', ['name' => 'quote'])
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-5">
                                <label class="form-label required" for="name">Name</label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $testimonial->name) }}" maxlength="120" required>
                            </div>
                            <div class="col-md-4 mb-5">
                                <label class="form-label" for="role">Role</label>
                                <input type="text" name="role" id="role" class="form-control" value="{{ old('role', $testimonial->role) }}" maxlength="150">
                            </div>
                            <div class="col-md-4 mb-5">
                                <label class="form-label" for="company">Company</label>
                                <input type="text" name="company" id="company" class="form-control" value="{{ old('company', $testimonial->company) }}" maxlength="150">
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="product_id">Product</label>
                                <select name="product_id" id="product_id" class="form-select">
                                    <option value="">General</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected((int) old('product_id', $testimonial->product_id) === $product->id)>{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="source_url">Source link</label>
                                <input type="url" name="source_url" id="source_url" class="form-control" value="{{ old('source_url', $testimonial->source_url) }}" placeholder="Review, post or email permalink">
                                @include('admin.partials.field-error', ['name' => 'source_url'])
                            </div>
                            <div class="col-md-4 mb-5">
                                <label class="form-label" for="sort_order">Order</label>
                                <input type="number" name="sort_order" id="sort_order" class="form-control" min="0" value="{{ old('sort_order', $testimonial->sort_order ?? 0) }}">
                            </div>
                            <div class="col-md-8 mb-5 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published" @checked(old('is_published', $testimonial->is_published))>
                                    <label class="form-check-label" for="is_published">Published — I confirm this testimonial is genuine</label>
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
