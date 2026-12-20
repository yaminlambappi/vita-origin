@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'inquiry')

@section('content')
    <x-storefront.correspondence :title="$studioCopy['inquiry_title']" :eyebrow="$studioCopy['studio_eyebrow']" :lead="$studioCopy['inquiry_lead']" :project="true">
        @if (session('status'))
            <div class="receipt-plate" role="status">
                <p class="eyebrow">Received</p>
                <h2 class="chapter-title">Inquiry received</h2>
                <p>{{ session('status') }}</p>
            </div>
        @else
            <form method="POST" action="{{ route('storefront.inquiry.store') }}" id="studio-message" class="brief-form" data-loading-form data-track-form="generate_lead">
                @csrf
                <div class="absolute -left-[9999px]" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <input type="hidden" name="form_token" value="{{ $formToken }}">
                <input type="hidden" name="source_page" value="{{ old('source_page', $sourcePage) }}">
                <h2 class="sheet-title">Your project brief</h2>
                @include('storefront.partials.direct-contact')
                <div class="brief-grid">
                    <div>
                        <label class="eyebrow" for="name">Name <span aria-hidden="true">*</span></label>
                        <input id="name" name="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror value="{{ old('name') }}" required class="input" autocomplete="name">
                        @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="eyebrow" for="email">Email <span aria-hidden="true">*</span></label>
                        <input id="email" name="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror type="email" value="{{ old('email') }}" required class="input" autocomplete="email">
                        @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="eyebrow" for="phone">Phone or WhatsApp <span class="normal-case tracking-normal">(optional)</span></label>
                        <input id="phone" name="phone" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror value="{{ old('phone') }}" class="input" autocomplete="tel" maxlength="40">
                        @error('phone')<p class="field-error" id="phone-error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="brief-block">
                    <label class="eyebrow" for="description">Project description <span aria-hidden="true">*</span></label>
                    <p class="brief-help" id="description-help">Describe the work in at least 20 characters.</p>
                    <textarea id="description" name="description" @error('description') aria-invalid="true" @enderror rows="4" placeholder="{{ $studioCopy['inquiry_placeholder'] }}" required minlength="20" maxlength="5000" aria-describedby="description-help{{ $errors->has('description') ? ' description-error' : '' }}" class="input">{{ old('description', request()->boolean('sample') && filled($studioCopy['inquiry_sample_prefill']) ? $studioCopy['inquiry_sample_prefill'].' ' : $assistantBrief) }}</textarea>
                    @error('description')<p class="field-error" id="description-error">{{ $message }}</p>@enderror
                </div>
                <details class="brief-options" @if (request()->filled('offer') || request()->filled('service') || collect(['offer','service_id','company','budget','timeline','deadline','reference_url','phone'])->contains(fn ($field) => filled(old($field)) || $errors->has($field))) open @endif>
                    <summary>Offers, budget &amp; timing <span>Optional</span></summary>
                    <div class="brief-grid">
                        <div>
                            <label class="eyebrow" for="offer">Offer</label>
                            <select id="offer" name="offer" @error('offer') aria-invalid="true" aria-describedby="offer-error" @enderror class="input">
                                <option value="">Not sure yet</option>
                                @foreach ($packages as $slug => $package)
                                    <option value="{{ $slug }}" @selected(old('offer', request()->query('offer')) === $slug)>{{ \App\Support\OfferCatalog::name($package) }}</option>
                                @endforeach
                            </select>
                            @error('offer')<p class="field-error" id="offer-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="eyebrow" for="service_id">Service</label>
                            <select id="service_id" name="service_id" @error('service_id') aria-invalid="true" aria-describedby="service_id-error" @enderror class="input">
                                <option value="">Not sure yet</option>
                                @foreach ($services as $service)
                                    <option value="{{ $service->id }}" @selected((string) old('service_id', $selectedServiceId) === (string) $service->id)>{{ $service->name }}</option>
                                @endforeach
                            </select>
                            @error('service_id')<p class="field-error" id="service_id-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="eyebrow" for="company">Company <span class="normal-case tracking-normal">(optional)</span></label>
                            <input id="company" name="company" @error('company') aria-invalid="true" aria-describedby="company-error" @enderror value="{{ old('company') }}" class="input" autocomplete="organization">
                            @error('company')<p class="field-error" id="company-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="eyebrow" for="budget">Budget range <span class="normal-case tracking-normal">(optional)</span></label>
                            <select id="budget" name="budget" @error('budget') aria-invalid="true" aria-describedby="budget-error" @enderror class="input">
                                <option value="">Prefer not to say</option>
                                @foreach (\App\Models\ProjectLead::BUDGETS as $value => $label)
                                    @continue($value === 'under_5k' && old('budget') !== $value)
                                    <option value="{{ $value }}" @selected(old('budget') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('budget')<p class="field-error" id="budget-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="eyebrow" for="timeline">Timeline <span class="normal-case tracking-normal">(optional)</span></label>
                            <select id="timeline" name="timeline" @error('timeline') aria-invalid="true" aria-describedby="timeline-error" @enderror class="input">
                                <option value="">Not sure</option>
                                @foreach (\App\Models\ProjectLead::TIMELINES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('timeline') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('timeline')<p class="field-error" id="timeline-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="eyebrow" for="deadline">Deadline <span class="normal-case tracking-normal">(optional)</span></label>
                            <input id="deadline" name="deadline" type="date" @error('deadline') aria-invalid="true" aria-describedby="deadline-error" @enderror value="{{ old('deadline') }}" min="{{ now()->toDateString() }}" class="input">
                            @error('deadline')<p class="field-error" id="deadline-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="eyebrow" for="reference_url">Reference link <span class="normal-case tracking-normal">(optional)</span></label>
                            <input id="reference_url" name="reference_url" type="url" @error('reference_url') aria-invalid="true" aria-describedby="reference_url-error" @enderror value="{{ old('reference_url') }}" maxlength="2048" class="input">
                            @error('reference_url')<p class="field-error" id="reference_url-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </details>
                @if ($errors->any())
                    <p class="field-error" role="alert">{{ $errors->first() }}</p>
                @endif
                <button class="transmit" data-loading-text="Sending…"><span data-button-label>Send inquiry</span><i aria-hidden="true"></i></button>
            </form>
        @endif
    </x-storefront.correspondence>
@endsection
