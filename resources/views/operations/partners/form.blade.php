@extends('layouts.base')
@section('title', $partner->exists ? 'Edit partner' : 'New partner')
@php $breadcrumb = [['title' => 'Partners', 'url' => route('partners.index')], ['title' => $partner->exists ? $partner->code : 'New']]; @endphp
@section('content')
    <form method="post" action="{{ $partner->exists ? route('partners.update', $partner) : route('partners.store') }}" class="card">
        @csrf
        @if ($partner->exists) @method('PUT') @endif
        <div class="card-header"><h2 class="mb-0">{{ $partner->exists ? 'Edit partner' : 'New partner' }}</h2></div>
        <div class="card-body row g-5">
            <div class="col-md-3"><label class="form-label required">Code</label><input name="code" class="form-control" value="{{ old('code', $partner->code) }}" required></div>
            <div class="col-md-5"><label class="form-label required">Name</label><input name="name" class="form-control" value="{{ old('name', $partner->name) }}" required></div>
            <div class="col-md-4">
                <label class="form-label required">Type</label>
                <select name="partner_type" class="form-select">
                    @foreach (['supplier','customer','distributor','carrier'] as $type)
                        <option value="{{ $type }}" @selected(old('partner_type', $partner->partner_type) === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $partner->email) }}"></div>
            <div class="col-md-4"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $partner->phone) }}"></div>
            <div class="col-md-4"><label class="form-label">Tax ID</label><input name="tax_id" class="form-control" value="{{ old('tax_id', $partner->tax_id) }}"></div>
            <div class="col-md-4"><label class="form-label">Payment terms</label><input name="payment_terms" class="form-control" value="{{ old('payment_terms', $partner->payment_terms) }}"></div>
            <div class="col-md-4"><label class="form-label">Credit limit</label><input name="credit_limit" class="form-control" value="{{ old('credit_limit', $partner->credit_limit) }}"></div>
            <div class="col-md-4"><label class="form-label">Currency</label><input name="currency_code" maxlength="3" class="form-control" value="{{ old('currency_code', $partner->currency_code ?: config('vita.default_currency')) }}"></div>
            <div class="col-12 d-flex gap-5">
                <label class="form-check form-check-custom form-check-solid"><input class="form-check-input" type="checkbox" name="is_approved" value="1" @checked(old('is_approved', $partner->is_approved))><span class="form-check-label">Approved</span></label>
                <label class="form-check form-check-custom form-check-solid"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $partner->is_active))><span class="form-check-label">Active</span></label>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-3">
            <a href="{{ route('partners.index') }}" class="btn btn-light">Cancel</a>
            <button class="btn btn-primary" type="submit">Save</button>
        </div>
    </form>
@endsection
