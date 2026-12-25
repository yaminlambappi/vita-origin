@extends('layouts.base')
@section('title', 'Manage Website — Contact Page')
@php
    $breadcrumb = [['title' => '02 — Manage Website'], ['title' => 'Contact Page']];
    $copy = $studio->page_copy ?? [];
@endphp
@section('actions')
    <div class="d-flex gap-2">
        <a href="{{ route('storefront.contact') }}" target="_blank" class="btn btn-sm btn-light-info"><i class="fa-solid fa-eye me-1"></i> Preview Contact Page</a>
        <a href="{{ route('enquiries.index') }}" class="btn btn-sm btn-light-primary">Inbox / Enquiries</a>
    </div>
@endsection
@section('content')
    <x-alert />
    <form method="POST" action="{{ route('cms.contact.update') }}">
        @csrf @method('PUT')
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">01 · Contact Page Hero Header</h3><span class="badge badge-light-primary">Section 01</span></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Eyebrow</label><input type="text" name="page_copy[contact_eyebrow]" class="form-control" value="{{ old('page_copy.contact_eyebrow', $copy['contact_eyebrow'] ?? 'Get in touch') }}"></div>
                    <div class="col-md-8"><label class="form-label">Heading</label><input type="text" name="page_copy[contact_title]" class="form-control" value="{{ old('page_copy.contact_title', $copy['contact_title'] ?? 'Contact Vita-Origin') }}"></div>
                    <div class="col-12"><label class="form-label">Lead Copy</label><textarea name="page_copy[contact_lead]" rows="2" class="form-control">{{ old('page_copy.contact_lead', $copy['contact_lead'] ?? 'Send a message about products, distribution or support.') }}</textarea></div>
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">02 · Contact Form &amp; Privacy Notice</h3><span class="badge badge-light-primary">Section 02</span></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Message Placeholder</label><input type="text" name="page_copy[contact_placeholder]" class="form-control" value="{{ old('page_copy.contact_placeholder', $copy['contact_placeholder'] ?? 'What would you like to ask?') }}"></div>
                    <div class="col-md-4"><label class="form-label">Privacy Notice</label><input type="text" name="page_copy[contact_privacy_note]" class="form-control" value="{{ old('page_copy.contact_privacy_note', $copy['contact_privacy_note'] ?? 'We only use your details to reply to you.') }}"></div>
                    <div class="col-md-4"><label class="form-label">Success Message</label><input type="text" name="page_copy[contact_received]" class="form-control" value="{{ old('page_copy.contact_received', $copy['contact_received'] ?? 'Thanks — your message has been sent.') }}"></div>
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">03 · Commercial &amp; Support Channels Aside</h3><span class="badge badge-light-primary">Section 03</span></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Contact Email</label><input type="email" name="contact_email" class="form-control" value="{{ old('contact_email', $general->contact_email) }}"></div>
                    <div class="col-md-4"><label class="form-label">Support Email</label><input type="email" name="support_email" class="form-control" value="{{ old('support_email', $general->support_email) }}"></div>
                    <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="{{ old('phone', $general->phone) }}"></div>
                    <div class="col-md-4"><label class="form-label">WhatsApp</label><input type="text" name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number', $general->whatsapp_number) }}"></div>
                    <div class="col-md-4"><label class="form-label">Support Hours</label><input type="text" name="support_hours" class="form-control" value="{{ old('support_hours', $general->support_hours) }}"></div>
                    <div class="col-md-4"><label class="form-label">Business Address</label><input type="text" name="address" class="form-control" value="{{ old('address', $general->address) }}"></div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">04 · Contact Page SEO Metadata</h3></div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label">SEO Title</label><input type="text" name="page_copy[contact_seo_title]" class="form-control" value="{{ old('page_copy.contact_seo_title', $copy['contact_seo_title'] ?? 'Contact | Vita-Origin') }}"></div>
                    <div class="col-md-6"><label class="form-label">SEO Description</label><input type="text" name="page_copy[contact_seo_description]" class="form-control" value="{{ old('page_copy.contact_seo_description', $copy['contact_seo_description'] ?? 'Contact Vita-Origin.') }}"></div>
                </div>
                <button type="submit" class="btn btn-primary">Save &amp; Publish Contact Page</button>
            </div>
        </div>
    </form>
@endsection
