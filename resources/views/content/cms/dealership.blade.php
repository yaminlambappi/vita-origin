@extends('layouts.base')
@section('title', 'Manage Website — Dealership Page')
@php
    $breadcrumb = [['title' => '02 — Manage Website'], ['title' => 'Dealership Page']];
    $copy = $studio->page_copy ?? [];
    $steps = $studio->page_sections['dealership_onboarding'] ?? [
        ['title' => '01 · Territory & Channel Review', 'body' => 'Tell us about your distribution network, retail outlets, or hospitality operations and the beverage families you wish to stock.'],
        ['title' => '02 · Written Commercial Terms', 'body' => 'Pack sizes, case configurations, minimum order quantities, and wholesale pricing are confirmed in writing by our commercial team.'],
        ['title' => '03 · QA-Released Dispatch', 'body' => 'Every order is allocated from FEFO-managed, quality-released lots with full batch documentation.'],
    ];
@endphp

@section('actions')
    <div class="d-flex gap-2">
        <a href="{{ route('storefront.inquiry') }}" target="_blank" class="btn btn-sm btn-light-info"><i class="fa-solid fa-eye me-1"></i> Preview Dealership Page</a>
        @if (Route::has('erp.dealership-applications.index'))
            <a href="{{ route('erp.dealership-applications.index') }}" class="btn btn-sm btn-primary">Review Applications</a>
        @endif
    </div>
@endsection

@section('content')
    <x-alert />
    <form method="POST" action="{{ route('cms.dealership.update') }}">
        @csrf
        @method('PUT')

        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">01 · Dealership &amp; Distributor Enquiry Header</h3>
                <span class="badge badge-light-primary">Frontend Section 01</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Eyebrow</label><input type="text" name="page_copy[studio_eyebrow]" class="form-control" value="{{ old('page_copy.studio_eyebrow', $copy['studio_eyebrow'] ?? 'Vita-Origin') }}"></div>
                    <div class="col-md-8"><label class="form-label">Page Headline</label><input type="text" name="page_copy[inquiry_title]" class="form-control" value="{{ old('page_copy.inquiry_title', $copy['inquiry_title'] ?? 'Distributor & Dealership Application') }}"></div>
                    <div class="col-12"><label class="form-label">Lead Instructions</label><textarea name="page_copy[inquiry_lead]" rows="2" class="form-control">{{ old('page_copy.inquiry_lead', $copy['inquiry_lead'] ?? 'Tell us about your territory and the products you are interested in.') }}</textarea></div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">02 · Application Form Guidance &amp; Confirmation</h3>
                <span class="badge badge-light-primary">Frontend Section 02</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Message Placeholder</label><input type="text" name="page_copy[inquiry_placeholder]" class="form-control" value="{{ old('page_copy.inquiry_placeholder', $copy['inquiry_placeholder'] ?? 'Which products and territory would you like to stock?') }}"></div>
                    <div class="col-md-6"><label class="form-label">Confirmation Message</label><input type="text" name="page_copy[inquiry_received]" class="form-control" value="{{ old('page_copy.inquiry_received', $copy['inquiry_received'] ?? 'Thank you. Your dealership application has been received.') }}"></div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">03 · Commercial Onboarding Steps Aside</h3>
                <span class="badge badge-light-primary">Frontend Section 03</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($steps as $i => $step)
                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <input type="text" class="form-control form-control-sm mb-2" name="onboarding_steps[{{ $i }}][title]" value="{{ $step['title'] ?? '' }}">
                                <textarea class="form-control form-control-sm" rows="3" name="onboarding_steps[{{ $i }}][body]">{{ $step['body'] ?? '' }}</textarea>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">04 · Dealership Page SEO Metadata</h3></div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label">SEO Title</label><input type="text" name="page_copy[inquiry_seo_title]" class="form-control" value="{{ old('page_copy.inquiry_seo_title', $copy['inquiry_seo_title'] ?? 'Become a Dealer or Distributor | Vita-Origin') }}"></div>
                    <div class="col-md-6"><label class="form-label">SEO Description</label><input type="text" name="page_copy[inquiry_seo_description]" class="form-control" value="{{ old('page_copy.inquiry_seo_description', $copy['inquiry_seo_description'] ?? 'Apply for a dealership or regional distribution partnership with Vita-Origin.') }}"></div>
                </div>
                <button type="submit" class="btn btn-primary">Save &amp; Publish Dealership Page</button>
            </div>
        </div>
    </form>
@endsection
