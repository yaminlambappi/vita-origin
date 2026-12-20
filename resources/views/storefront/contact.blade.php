@extends('storefront.layouts.app')

@php
    $field = fn (string $name) => $errors->has($name) ? 'aria-invalid=true aria-describedby=' . $name . '-error' : '';
@endphp

@section('tone', 'ink')
@section('room', 'contact')

@section('content')
    <x-storefront.correspondence :title="$studioCopy['contact_title']" :eyebrow="$studioCopy['contact_eyebrow']" :lead="$studioCopy['contact_lead']">
        @if (session('status'))
            <div class="notice-success mb-6" role="status"><x-storefront.icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="notice-error mb-6" role="alert"><x-storefront.icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />Please check the highlighted fields.</div>
        @endif

        <form method="POST" action="{{ route('storefront.contact.store') }}" class="brief-form space-y-5" id="studio-message" novalidate data-loading-form data-track-form="generate_lead">
            @csrf
            <input type="hidden" name="form_token" value="{{ $formToken }}">
            <input type="hidden" name="source_page" value="{{ old('source_page', $sourcePage) }}">
            <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <h2 class="sheet-title">Your message</h2>
            <div class="brief-grid">
                <div>
                    <label for="name" class="eyebrow">Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required maxlength="150" autocomplete="name" class="input" {!! $field('name') !!}>
                    @error('name')<p id="name-error" class="field-error"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="eyebrow">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" class="input" {!! $field('email') !!}>
                    @error('email')<p id="email-error" class="field-error"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="eyebrow">Phone or WhatsApp <span class="normal-case tracking-normal">(optional)</span></label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel" class="input" {!! $field('phone') !!}>
                    @error('phone')<p id="phone-error" class="field-error"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $message }}</p>@enderror
                </div>
            </div>

            <fieldset>
                <legend class="eyebrow">Topic</legend>
                <div class="topic-switch">
                    @foreach ($types as $value => $label)
                        <label>
                            <input type="radio" name="type" value="{{ $value }}" class="peer sr-only" @checked(old('type', request('type', 'general')) === $value)>
                            <span class="chip">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('type')<p class="field-error"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $message }}</p>@enderror
            </fieldset>

            <div class="brief-grid">
                <div>
                    <label for="subject" class="eyebrow">Subject</label>
                    <input id="subject" name="subject" value="{{ old('subject') }}" required minlength="3" maxlength="200" class="input" {!! $field('subject') !!}>
                    @error('subject')<p id="subject-error" class="field-error"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="service_name" class="eyebrow">Which service do you need?</label>
                    <select id="service_name" name="service_name" class="input">
                        <option value="">Not sure yet</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->name }}" @selected(old('service_name', $prefilledService) === $service->name)>{{ $service->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="budget" class="eyebrow">Budget range <span class="normal-case tracking-normal">(optional)</span></label>
                    <select id="budget" name="budget" class="input">
                        <option value="">Prefer not to say</option>
                        @foreach (\App\Models\ProjectLead::BUDGETS as $value => $label)
                            @continue($value === 'under_5k')
                            <option value="{{ $value }}" @selected(old('budget') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="message" class="eyebrow">Message</label>
                <textarea id="message" name="message" rows="4" minlength="10" placeholder="{{ $studioCopy['contact_placeholder'] }}" required maxlength="5000" class="input" {!! $field('message') !!}>{{ old('message') }}</textarea>
                @error('message')<p id="message-error" class="field-error"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $message }}</p>@enderror
                @error('form_token')<p class="field-error"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $message }}</p>@enderror
            </div>
            <div class="contact-submit">
                @if (in_array('privacy-policy', $publishedPages, true))
                    <p class="text-sm text-muted">By sending this form you agree to our <a href="{{ url('/privacy-policy') }}" class="text-link">privacy policy</a>.</p>
                @else
                    <p class="text-sm text-muted">{{ $studioCopy['contact_privacy_note'] }}</p>
                @endif
                <button type="submit" class="transmit" data-loading-text="Sending…"><span data-button-label>Send message</span><i aria-hidden="true"></i></button>
            </div>
        </form>

        <x-slot:aside>
            <aside class="desk-aside">
                <div class="desk-plate">
                    <h2>{{ $studioCopy['contact_write_title'] }}</h2>
                    <ul class="desk-list">
                        <li><a href="{{ route('storefront.faq') }}">Read the FAQ</a> {{ $studioCopy['contact_faq_note'] }}</li>
                        <li>{{ $studioCopy['contact_inquiry_note'] }} <a href="{{ route('storefront.inquiry') }}">{{ $studioCopy['inquiry_title'] }}</a>.</li>
                        <li>{{ $studioCopy['contact_write_note'] }}</li>
                    </ul>
                    @include('storefront.partials.direct-contact')
                </div>
                @if ($store->support_email || $store->contact_email || $store->support_hours || $store->support_response_time)
                    <div class="desk-plate">
                        <h2>Contact details</h2>
                        <dl class="fact-register">
                            @if ($store->contact_email)<div><dt class="mono">General</dt><dd><a href="mailto:{{ $store->contact_email }}">{{ $store->contact_email }}</a></dd></div>@endif
                            @if ($store->support_email)<div><dt class="mono">Support</dt><dd><a href="mailto:{{ $store->support_email }}">{{ $store->support_email }}</a></dd></div>@endif
                            @if ($store->support_hours)<div><dt class="mono">Hours</dt><dd>{{ $store->support_hours }}</dd></div>@endif
                            @if ($store->support_response_time)<div><dt class="mono">Typical reply</dt><dd>{{ $store->support_response_time }}</dd></div>@endif
                        </dl>
                    </div>
                @endif
            </aside>
        </x-slot:aside>
    </x-storefront.correspondence>
@endsection
