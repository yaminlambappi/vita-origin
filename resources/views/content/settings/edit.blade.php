@extends('layouts.base')
@section('title', 'Store settings')

@php
    $breadcrumb = [['title' => 'Content'], ['title' => 'Store settings']];
    $tabs = ['general' => 'Brand & contact', 'homepage' => 'Homepage', 'seo' => 'SEO', 'integrations' => 'Integrations & newsletter'];
    $pairs = fn (string $field, array $current) => old($field, $current) ?: [];
@endphp

@section('content')
    <x-alert />

    @if ($unpublishedLegalPages->isNotEmpty())
        <div class="alert alert-warning">Legal pages awaiting review and publication: {{ $unpublishedLegalPages->implode(', ') }}. <a href="{{ route('pages.index') }}">Manage pages</a></div>
    @endif

    <div class="row g-5">
        <div class="col-xl-9">
            <div class="card">
                <div class="card-header card-header-stretch">
                    <ul class="nav nav-tabs nav-line-tabs nav-stretch fs-6 border-0">
                        @foreach ($tabs as $key => $label)
                            <li class="nav-item"><a class="nav-link {{ $tab === $key ? 'active' : '' }}" data-bs-toggle="tab" href="#settings_{{ $key }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        {{-- General --}}
                        <div class="tab-pane fade {{ $tab === 'general' ? 'show active' : '' }}" id="settings_general">
                            <form method="POST" action="{{ route('settings.update', 'general') }}" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                <div class="row">
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label required" for="brand_name">Brand name</label>
                                        <input type="text" name="brand_name" id="brand_name" class="form-control" value="{{ old('brand_name', $general->brand_name) }}" maxlength="80" required>
                                        <div class="form-text">The page title suffix uses APP_NAME from the environment.</div>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label required" for="tagline">Tagline</label>
                                        <input type="text" name="tagline" id="tagline" class="form-control" value="{{ old('tagline', $general->tagline) }}" maxlength="160" required>
                                    </div>
                                    <div class="col-12 mb-5">
                                        <label class="form-label" for="logo">Logo</label>
                                        @if ($general->logo_path)
                                            <div class="d-flex align-items-center gap-3 mb-2">
                                                <img src="{{ Storage::disk('public')->url($general->logo_path) }}" alt="" style="max-height: 48px" class="border rounded p-1 bg-light">
                                                <label class="form-check"><input type="checkbox" class="form-check-input" name="remove_logo" value="1"> <span class="form-check-label">Use the default logo</span></label>
                                            </div>
                                        @endif
                                        <input type="file" name="logo" id="logo" class="form-control" accept="image/png,image/jpeg,image/webp">
                                        <div class="form-text">PNG with a transparent background works best.</div>
                                        @include('admin.partials.field-error', ['name' => 'logo'])
                                    </div>
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="contact_email">Contact email</label>
                                        <input type="email" name="contact_email" id="contact_email" class="form-control" value="{{ old('contact_email', $general->contact_email) }}">
                                    </div>
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="support_email">Support email</label>
                                        <input type="email" name="support_email" id="support_email" class="form-control" value="{{ old('support_email', $general->support_email) }}">
                                    </div>
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="notification_email">Admin notifications to</label>
                                        <input type="email" name="notification_email" id="notification_email" class="form-control" value="{{ old('notification_email', $general->notification_email) }}">
                                        <div class="form-text">New project inquiries and contact messages.</div>
                                    </div>
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="phone">Phone</label>
                                        <input type="text" name="phone" id="phone" class="form-control" value="{{ old('phone', $general->phone) }}" maxlength="40">
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label" for="whatsapp_number">WhatsApp number</label>
                                        <input type="text" name="whatsapp_number" id="whatsapp_number" class="form-control" value="{{ old('whatsapp_number', $general->whatsapp_number) }}" maxlength="40" placeholder="+1 202 555 0101">
                                        <div class="form-text">Include the country code. Leave blank to hide the WhatsApp link.</div>
                                    </div>
                                    <div class="col-md-8 mb-5">
                                        <label class="form-label" for="address">Business address</label>
                                        <input type="text" name="address" id="address" class="form-control" value="{{ old('address', $general->address) }}" maxlength="300">
                                    </div>
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="currency">Currency</label>
                                        <select name="currency" id="currency" class="form-select"><option value="USD">USD — US dollar</option></select>
                                        <div class="form-text">Used for project quotes. Amounts on the site are shown in US dollars.</div>
                                    </div>
                                    <div class="col-md-8 mb-5">
                                        <label class="form-label required" for="tax_note">Tax note</label>
                                        <input type="text" name="tax_note" id="tax_note" class="form-control" value="{{ old('tax_note', $general->tax_note) }}" maxlength="300" required>
                                        <div class="form-text">Shown next to prices.</div>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label" for="support_hours">Support hours</label>
                                        <input type="text" name="support_hours" id="support_hours" class="form-control" value="{{ old('support_hours', $general->support_hours) }}" maxlength="120" placeholder="Mon–Fri, 9:00–18:00 GMT+6">
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <label class="form-label" for="support_response_time">Typical response time</label>
                                        <input type="text" name="support_response_time" id="support_response_time" class="form-control" value="{{ old('support_response_time', $general->support_response_time) }}" maxlength="120" placeholder="within two business days">
                                    </div>
                                    <div class="col-12 mb-5">
                                        <label class="form-label required" for="footer_text">Footer text</label>
                                        <input type="text" name="footer_text" id="footer_text" class="form-control" value="{{ old('footer_text', $general->footer_text) }}" maxlength="300" required>
                                    </div>
                                    <div class="col-12 mb-3"><h4>Social links</h4></div>
                                    @foreach ($socialNetworks as $key => $label)
                                        <div class="col-md-4 mb-5">
                                            <label class="form-label" for="social_{{ $key }}">{{ $label }}</label>
                                            <input type="url" name="social_links[{{ $key }}]" id="social_{{ $key }}" class="form-control" value="{{ old("social_links.{$key}", $general->social_links[$key] ?? '') }}" placeholder="https://">
                                            @include('admin.partials.field-error', ['name' => "social_links.{$key}"])
                                        </div>
                                    @endforeach
                                    <div class="col-12 mb-3"><h4>Promotional banner</h4></div>
                                    <div class="col-md-3 mb-5 d-flex align-items-end">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="announcement_enabled" value="1" id="announcement_enabled" @checked(old('announcement_enabled', $general->announcement_enabled))>
                                            <label class="form-check-label" for="announcement_enabled">Show banner</label>
                                        </div>
                                    </div>
                                    <div class="col-md-5 mb-5">
                                        <label class="form-label" for="announcement_text">Banner text</label>
                                        <input type="text" name="announcement_text" id="announcement_text" class="form-control" value="{{ old('announcement_text', $general->announcement_text) }}" maxlength="200">
                                        @include('admin.partials.field-error', ['name' => 'announcement_text'])
                                    </div>
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="announcement_url">Banner link</label>
                                        <input type="url" name="announcement_url" id="announcement_url" class="form-control" value="{{ old('announcement_url', $general->announcement_url) }}">
                                    </div>
                                </div>
                                <button class="btn btn-primary">Save brand & contact</button>
                            </form>
                        </div>

                        {{-- Homepage --}}
                        <div class="tab-pane fade {{ $tab === 'homepage' ? 'show active' : '' }}" id="settings_homepage">
                            <form method="POST" action="{{ route('settings.update', 'homepage') }}">
                                @csrf
                                @method('PUT')
                                <h4 class="mb-4">Hero</h4>
                                <div class="row">
                                    <div class="col-md-4 mb-5"><label class="form-label required" for="hero_eyebrow">Eyebrow</label><input type="text" name="hero_eyebrow" id="hero_eyebrow" class="form-control" value="{{ old('hero_eyebrow', $homepage->hero_eyebrow) }}" maxlength="80"></div>
                                    <div class="col-md-8 mb-5"><label class="form-label required" for="hero_title">Headline</label><input type="text" name="hero_title" id="hero_title" class="form-control" value="{{ old('hero_title', $homepage->hero_title) }}" maxlength="160"></div>
                                    <div class="col-12 mb-5"><label class="form-label required" for="hero_subtitle">Supporting text</label><textarea name="hero_subtitle" id="hero_subtitle" rows="2" class="form-control" maxlength="400">{{ old('hero_subtitle', $homepage->hero_subtitle) }}</textarea></div>
                                    <div class="col-md-3 mb-5"><label class="form-label required" for="hero_primary_label">Primary button</label><input type="text" name="hero_primary_label" id="hero_primary_label" class="form-control" value="{{ old('hero_primary_label', $homepage->hero_primary_label) }}" maxlength="40"></div>
                                    <div class="col-md-3 mb-5"><label class="form-label" for="hero_primary_url">Primary link</label><input type="text" name="hero_primary_url" id="hero_primary_url" class="form-control" value="{{ old('hero_primary_url', $homepage->hero_primary_url) }}" placeholder="/products"></div>
                                    <div class="col-md-3 mb-5"><label class="form-label required" for="hero_secondary_label">Secondary button</label><input type="text" name="hero_secondary_label" id="hero_secondary_label" class="form-control" value="{{ old('hero_secondary_label', $homepage->hero_secondary_label) }}" maxlength="40"></div>
                                    <div class="col-md-3 mb-5"><label class="form-label" for="hero_secondary_url">Secondary link</label><input type="text" name="hero_secondary_url" id="hero_secondary_url" class="form-control" value="{{ old('hero_secondary_url', $homepage->hero_secondary_url) }}" placeholder="/bundles"></div>
                                </div>

                                @foreach (['value_props' => 'Value propositions', 'why_items' => 'Why Vita-Origin points'] as $field => $label)
                                    <h4 class="mb-4 mt-3">{{ $label }}</h4>
                                    @if ($field === 'why_items')
                                        <div class="row">
                                            <div class="col-md-4 mb-5"><label class="form-label required" for="why_title">Section title</label><input type="text" name="why_title" id="why_title" class="form-control" value="{{ old('why_title', $homepage->why_title) }}" maxlength="80"></div>
                                            <div class="col-md-8 mb-5"><label class="form-label required" for="why_intro">Introduction</label><input type="text" name="why_intro" id="why_intro" class="form-control" value="{{ old('why_intro', $homepage->why_intro) }}" maxlength="400"></div>
                                        </div>
                                    @endif
                                    @php($items = $pairs($field, $homepage->{$field}))
                                    @for ($i = 0; $i < 6; $i++)
                                        <div class="row g-3 mb-3">
                                            <div class="col-md-4"><input type="text" name="{{ $field }}[{{ $i }}][title]" class="form-control form-control-sm" value="{{ $items[$i]['title'] ?? '' }}" placeholder="Title" maxlength="80" aria-label="{{ $label }} {{ $i + 1 }} title"></div>
                                            <div class="col-md-8"><input type="text" name="{{ $field }}[{{ $i }}][body]" class="form-control form-control-sm" value="{{ $items[$i]['body'] ?? '' }}" placeholder="Description" maxlength="300" aria-label="{{ $label }} {{ $i + 1 }} description"></div>
                                        </div>
                                    @endfor
                                    <div class="form-text mb-4">Leave a title empty to remove that item.</div>
                                @endforeach

                                <h4 class="mb-4 mt-3">Quality, support & call to action</h4>
                                <div class="row">
                                    <div class="col-md-4 mb-5"><label class="form-label required" for="quality_title">Quality title</label><input type="text" name="quality_title" id="quality_title" class="form-control" value="{{ old('quality_title', $homepage->quality_title) }}" maxlength="80"></div>
                                    <div class="col-md-8 mb-5"><label class="form-label required" for="quality_body">Quality text</label><input type="text" name="quality_body" id="quality_body" class="form-control" value="{{ old('quality_body', $homepage->quality_body) }}" maxlength="400"></div>
                                    <div class="col-md-4 mb-5"><label class="form-label required" for="support_title">Support title</label><input type="text" name="support_title" id="support_title" class="form-control" value="{{ old('support_title', $homepage->support_title) }}" maxlength="80"></div>
                                    <div class="col-md-8 mb-5"><label class="form-label required" for="support_body">Support text</label><input type="text" name="support_body" id="support_body" class="form-control" value="{{ old('support_body', $homepage->support_body) }}" maxlength="400"></div>
                                    <div class="col-md-4 mb-5"><label class="form-label required" for="cta_title">CTA title</label><input type="text" name="cta_title" id="cta_title" class="form-control" value="{{ old('cta_title', $homepage->cta_title) }}" maxlength="120"></div>
                                    <div class="col-md-8 mb-5"><label class="form-label required" for="cta_body">CTA text</label><input type="text" name="cta_body" id="cta_body" class="form-control" value="{{ old('cta_body', $homepage->cta_body) }}" maxlength="300"></div>
                                    <div class="col-md-4 mb-5"><label class="form-label required" for="cta_label">CTA button</label><input type="text" name="cta_label" id="cta_label" class="form-control" value="{{ old('cta_label', $homepage->cta_label) }}" maxlength="40"></div>
                                    <div class="col-md-8 mb-5"><label class="form-label" for="cta_url">CTA link</label><input type="text" name="cta_url" id="cta_url" class="form-control" value="{{ old('cta_url', $homepage->cta_url) }}" placeholder="/products"></div>
                                    <div class="col-md-6 mb-5">
                                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="show_testimonials" value="1" id="show_testimonials" @checked(old('show_testimonials', $homepage->show_testimonials))><label class="form-check-label" for="show_testimonials">Show testimonials (when published ones exist)</label></div>
                                    </div>
                                    <div class="col-md-6 mb-5">
                                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="show_newsletter" value="1" id="show_newsletter" @checked(old('show_newsletter', $homepage->show_newsletter))><label class="form-check-label" for="show_newsletter">Show newsletter sign-up</label></div>
                                    </div>
                                </div>
                                <button class="btn btn-primary">Save homepage</button>
                            </form>
                        </div>

                        {{-- SEO --}}
                        <div class="tab-pane fade {{ $tab === 'seo' ? 'show active' : '' }}" id="settings_seo">
                            <form method="POST" action="{{ route('settings.update', 'seo') }}" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                <div class="row">
                                    <div class="col-md-9 mb-5"><label class="form-label required" for="default_title">Homepage title</label><input type="text" name="default_title" id="default_title" class="form-control" value="{{ old('default_title', $seo->default_title) }}" maxlength="120"></div>
                                    <div class="col-md-3 mb-5"><label class="form-label required" for="title_separator">Title separator</label><input type="text" name="title_separator" id="title_separator" class="form-control" value="{{ old('title_separator', $seo->title_separator) }}" maxlength="5"></div>
                                    <div class="col-12 mb-5"><label class="form-label required" for="default_description">Default description</label><textarea name="default_description" id="default_description" rows="2" class="form-control" maxlength="320">{{ old('default_description', $seo->default_description) }}</textarea></div>
                                    <div class="col-12 mb-5">
                                        <label class="form-label" for="og_image">Default social image</label>
                                        @if ($seo->og_image_path)
                                            <div class="d-flex align-items-center gap-3 mb-2">
                                                <img src="{{ Storage::disk('public')->url($seo->og_image_path) }}" alt="" style="max-height: 90px" class="border rounded">
                                                <label class="form-check"><input type="checkbox" class="form-check-input" name="remove_og_image" value="1"> <span class="form-check-label">Remove</span></label>
                                            </div>
                                        @endif
                                        <input type="file" name="og_image" id="og_image" class="form-control" accept="image/png,image/jpeg,image/webp">
                                        <div class="form-text">1200×630 recommended.</div>
                                        @include('admin.partials.field-error', ['name' => 'og_image'])
                                    </div>
                                    <div class="col-md-4 mb-5"><label class="form-label" for="twitter_handle">X (Twitter) handle</label><input type="text" name="twitter_handle" id="twitter_handle" class="form-control" value="{{ old('twitter_handle', $seo->twitter_handle) }}" placeholder="@vita-origin">@include('admin.partials.field-error', ['name' => 'twitter_handle'])</div>
                                    <div class="col-md-4 mb-5"><label class="form-label" for="google_site_verification">Google verification code</label><input type="text" name="google_site_verification" id="google_site_verification" class="form-control" value="{{ old('google_site_verification', $seo->google_site_verification) }}">@include('admin.partials.field-error', ['name' => 'google_site_verification'])</div>
                                    <div class="col-md-4 mb-5"><label class="form-label" for="bing_site_verification">Bing verification code</label><input type="text" name="bing_site_verification" id="bing_site_verification" class="form-control" value="{{ old('bing_site_verification', $seo->bing_site_verification) }}">@include('admin.partials.field-error', ['name' => 'bing_site_verification'])</div>
                                </div>
                                <button class="btn btn-primary">Save SEO</button>
                            </form>
                        </div>

                        {{-- Integrations --}}
                        <div class="tab-pane fade {{ $tab === 'integrations' ? 'show active' : '' }}" id="settings_integrations">
                            <form method="POST" action="{{ route('settings.update', 'integrations') }}">
                                @csrf
                                @method('PUT')
                                <h4 class="mb-4">Analytics</h4>
                                <div class="row">
                                    <div class="col-md-6 mb-5"><label class="form-label" for="ga4_measurement_id">Google Analytics 4 measurement ID</label><input type="text" name="ga4_measurement_id" id="ga4_measurement_id" class="form-control" value="{{ old('ga4_measurement_id', $integrations->ga4_measurement_id) }}" placeholder="G-XXXXXXXXXX">@include('admin.partials.field-error', ['name' => 'ga4_measurement_id'])</div>
                                    <div class="col-md-6 mb-5"><label class="form-label" for="gtm_container_id">Google Tag Manager container ID</label><input type="text" name="gtm_container_id" id="gtm_container_id" class="form-control" value="{{ old('gtm_container_id', $integrations->gtm_container_id) }}" placeholder="GTM-XXXXXXX">@include('admin.partials.field-error', ['name' => 'gtm_container_id'])</div>
                                    <div class="col-md-6 mb-5"><label class="form-label" for="plausible_domain">Plausible domain</label><input type="text" name="plausible_domain" id="plausible_domain" class="form-control" value="{{ old('plausible_domain', $integrations->plausible_domain) }}" placeholder="vita-origin.local">@include('admin.partials.field-error', ['name' => 'plausible_domain'])</div>
                                    <div class="col-md-6 mb-5 d-flex align-items-end">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="analytics_require_consent" value="1" id="analytics_require_consent" @checked(old('analytics_require_consent', $integrations->analytics_require_consent))>
                                            <label class="form-check-label" for="analytics_require_consent">Require consent before analytics storage</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-text mb-5">
                                    Analytics load on public pages only. If a GTM container is set, the standalone GA4 snippet is skipped so page views are not double-counted — configure GA4 inside GTM instead.
                                    Enable consent mode when a cookie banner or CMP will call <code>window.vitaOriginGrantAnalyticsConsent()</code>. Never send names, emails, or phone numbers to analytics.
                                </div>
                                <h4 class="mb-4">Newsletter</h4>
                                <div class="row">
                                    <div class="col-md-12 mb-5"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="newsletter_enabled" value="1" id="newsletter_enabled" @checked(old('newsletter_enabled', $integrations->newsletter_enabled))><label class="form-check-label" for="newsletter_enabled">Accept newsletter sign-ups</label></div></div>
                                    <div class="col-md-5 mb-5"><label class="form-label required" for="newsletter_title">Sign-up heading</label><input type="text" name="newsletter_title" id="newsletter_title" class="form-control" value="{{ old('newsletter_title', $integrations->newsletter_title) }}" maxlength="120"></div>
                                    <div class="col-md-7 mb-5"><label class="form-label required" for="newsletter_body">Sign-up text</label><input type="text" name="newsletter_body" id="newsletter_body" class="form-control" value="{{ old('newsletter_body', $integrations->newsletter_body) }}" maxlength="300"></div>
                                </div>
                                <button class="btn btn-primary">Save integrations</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Server configuration</h3></div>
                <div class="card-body">
                    @foreach ($environment as $label => $ok)
                        <div class="d-flex align-items-start py-1 fs-7">
                            <i class="{{ $ok ? 'fa-solid fa-circle-check text-success' : 'fa-solid fa-circle-exclamation text-warning' }} fs-4 me-2 mt-1" aria-hidden="true"></i>
                            <span>{{ $label }}</span>
                        </div>
                    @endforeach
                    <div class="text-muted fs-8 mt-3">Read-only. Change these in the server's .env file.</div>
                </div>
            </div>
        </div>
    </div>
@endsection
