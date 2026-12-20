@extends('layouts.base')
@section('title', $discount->exists ? 'Edit discount' : 'New discount')

@php
    $breadcrumb = [['title' => 'Sales'], ['title' => 'Discount codes', 'url' => route('discounts.index')], ['title' => $discount->exists ? 'Edit' : 'New']];
    $selected = collect(old('products', $discount->exists ? $discount->products->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    $value = old('value', $discount->exists ? ($discount->type === 'fixed' ? \App\Support\Money::toDecimal($discount->value) : $discount->value) : '');
@endphp

@section('content')
    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <x-alert />
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ $discount->exists ? route('discounts.update', $discount) : route('discounts.store') }}">
                        @csrf
                        @if ($discount->exists) @method('PUT') @endif
                        <div class="row">
                            <div class="col-md-6 mb-5">
                                <label class="form-label required" for="code">Code</label>
                                <input type="text" name="code" id="code" class="form-control text-uppercase font-monospace" value="{{ old('code', $discount->code) }}" maxlength="50" required>
                                <div class="form-text">Letters and numbers only — must match the Gumroad discount code exactly.</div>
                                @include('admin.partials.field-error', ['name' => 'code'])
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="description">Internal description</label>
                                <input type="text" name="description" id="description" class="form-control" value="{{ old('description', $discount->description) }}" maxlength="255">
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label required" for="type">Type</label>
                                <select name="type" id="type" class="form-select">
                                    @foreach (\App\Models\Discount::TYPES as $key => $label)
                                        <option value="{{ $key }}" @selected(old('type', $discount->type) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label required" for="value">Value</label>
                                <input type="number" step="0.01" min="0" name="value" id="value" class="form-control" value="{{ $value }}">
                                <div class="form-text">Percent (1–100) or amount in {{ store_currency() }}.</div>
                                @include('admin.partials.field-error', ['name' => 'value'])
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="starts_at">Valid from</label>
                                <input type="datetime-local" name="starts_at" id="starts_at" class="form-control" value="{{ old('starts_at', $discount->starts_at?->format('Y-m-d\TH:i')) }}">
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="ends_at">Valid until</label>
                                <input type="datetime-local" name="ends_at" id="ends_at" class="form-control" value="{{ old('ends_at', $discount->ends_at?->format('Y-m-d\TH:i')) }}">
                                @include('admin.partials.field-error', ['name' => 'ends_at'])
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label" for="usage_limit">Usage limit</label>
                                <input type="number" name="usage_limit" id="usage_limit" class="form-control" min="1" value="{{ old('usage_limit', $discount->usage_limit) }}" placeholder="Unlimited">
                                <div class="form-text">Counted from confirmed Gumroad purchases. Set the same limit in Gumroad.</div>
                            </div>
                            <div class="col-md-6 mb-5 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $discount->is_active))>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="applies_to_all" value="1" id="applies_to_all" @checked(old('applies_to_all', $discount->applies_to_all))>
                                    <label class="form-check-label" for="applies_to_all">Applies to all products and bundles</label>
                                </div>
                            </div>
                            <div class="col-12 mb-5" id="product_picker">
                                <label class="form-label" for="products">Specific products</label>
                                <select name="products[]" id="products" class="form-select select2" multiple data-placeholder="Choose products">
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected($selected->contains($product->id))>{{ $product->name }}</option>
                                    @endforeach
                                </select>
                                @include('admin.partials.field-error', ['name' => 'products'])
                            </div>
                        </div>
                        <button class="btn btn-primary">{{ $discount->exists ? 'Save changes' : 'Create discount' }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var toggle = document.getElementById('applies_to_all');
            var picker = document.getElementById('product_picker');
            var sync = function () { picker.style.display = toggle.checked ? 'none' : ''; };
            toggle.addEventListener('change', sync);
            sync();
        })();
    </script>
@endpush
