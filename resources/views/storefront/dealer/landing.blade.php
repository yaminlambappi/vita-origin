@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'inquiry')

@section('content')
    <x-storefront.correspondence title="Become a Vita-Origin Dealer or Distributor" eyebrow="Wholesale & Regional Distribution" lead="Apply for an authorized wholesale account or sign in to the Dealer Portal to place bulk carton and case orders." :project="true">
        @if (session('status'))
            <div class="receipt-plate mb-4" role="status"><p>{{ session('status') }}</p></div>
        @endif
        @if ($errors->any())
            <div class="notice-error mb-4" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="commerce-card mb-6">
            <div class="commerce-card-head">
                <div>
                    <p class="eyebrow" style="margin-bottom:.25rem">Existing Approved Dealers &amp; Distributors</p>
                    <p style="margin:0;color:var(--muted)">Already approved? Sign in to view wholesale price lists, carton/case conversions, credit limits, and place bulk orders.</p>
                </div>
                @auth
                    <a href="{{ route('storefront.dealer.dashboard') }}" class="pill pill-sm">Open Dealer Portal <x-storefront.liquid-icon name="out"/></a>
                @else
                    <a href="{{ route('login') }}" class="pill pill-sm">Dealer Sign In <x-storefront.liquid-icon name="next"/></a>
                @endauth
            </div>
            <div class="dealer-steps-strip">
                <div><strong>01 · Apply</strong><span>Submit trade &amp; territory details</span></div>
                <div><strong>02 · Review</strong><span>Commercial &amp; credit verification</span></div>
                <div><strong>03 · Activate</strong><span>One-time secure portal setup</span></div>
                <div><strong>04 · Order</strong><span>Wholesale carton &amp; case supply</span></div>
            </div>
            <div class="dealer-portfolio-strip" aria-label="Wholesale beverage portfolio and MOQ">
                <div class="dealer-portfolio-item">
                    <img src="{{ asset('liquid/water.webp') }}" alt="" width="28" height="44">
                    <div><strong>Drinking Water</strong><span>12× / 24× Cases · Retail &amp; HoReCa</span></div>
                </div>
                <div class="dealer-portfolio-item">
                    <img src="{{ asset('liquid/electrolyte.webp') }}" alt="" width="28" height="44">
                    <div><strong>Electrolyte Drinks</strong><span>Sport-Cap Trays · Active Channels</span></div>
                </div>
                <div class="dealer-portfolio-item">
                    <img src="{{ asset('liquid/juice.webp') }}" alt="" width="28" height="44">
                    <div><strong>Fruit Juice</strong><span>FEFO Managed · Café &amp; Grocery</span></div>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('storefront.dealership.apply') }}" enctype="multipart/form-data" class="brief-form">
            @csrf
            <h2 class="sheet-title">Submit Dealership / Distribution Application</h2>
            <div class="brief-grid">
                <div>
                    <label class="eyebrow" for="applicant_type">Partnership Tier *</label>
                    <select id="applicant_type" name="applicant_type" class="input" required>
                        <option value="dealer" @selected(old('applicant_type') === 'dealer')>Wholesale Dealer (Carton / Case Supply)</option>
                        <option value="distributor" @selected(old('applicant_type') === 'distributor')>Regional Distributor (Territory / Pallet Supply)</option>
                    </select>
                </div>
                <div>
                    <label class="eyebrow" for="applicant_name">Applicant Full Name *</label>
                    <input id="applicant_name" name="applicant_name" value="{{ old('applicant_name') }}" required class="input">
                </div>
                <div>
                    <label class="eyebrow" for="business_name">Business / Trade Name *</label>
                    <input id="business_name" name="business_name" value="{{ old('business_name') }}" required class="input">
                </div>
            </div>

            <div class="brief-grid mt-3">
                <div>
                    <label class="eyebrow" for="contact_number">Contact Phone / WhatsApp *</label>
                    <input id="contact_number" name="contact_number" value="{{ old('contact_number') }}" required class="input">
                </div>
                <div>
                    <label class="eyebrow" for="email">Business Email *</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input">
                </div>
                <div>
                    <label class="eyebrow" for="city">City / District *</label>
                    <input id="city" name="city" value="{{ old('city', 'Dhaka') }}" required class="input">
                </div>
            </div>

            <div class="brief-grid mt-3">
                <div>
                    <label class="eyebrow" for="preferred_territory">Operating Territory / Area *</label>
                    <input id="preferred_territory" name="preferred_territory" value="{{ old('preferred_territory') }}" placeholder="e.g. Dhaka North, Chattogram Metro, Rajshahi" required class="input">
                </div>
                <div>
                    <label class="eyebrow" for="business_experience">Beverage / FMCG Experience</label>
                    <input id="business_experience" name="business_experience" value="{{ old('business_experience') }}" placeholder="Years in trade & existing channels" class="input">
                </div>
                <div>
                    <label class="eyebrow" for="distribution_capacity">Monthly Volume / Storage Capacity</label>
                    <input id="distribution_capacity" name="distribution_capacity" value="{{ old('distribution_capacity') }}" placeholder="e.g. 500 cases/month, covered van" class="input">
                </div>
            </div>

            <div class="brief-block mt-3">
                <label class="eyebrow" for="business_address">Warehouse / Business Address *</label>
                <textarea id="business_address" name="business_address" rows="2" required class="input">{{ old('business_address') }}</textarea>
            </div>

            <div class="brief-grid mt-3">
                <div>
                    <label class="eyebrow" for="supporting_document">Trade License / Business Document (PDF/JPG/PNG)</label>
                    <input id="supporting_document" type="file" name="supporting_document" accept=".pdf,.jpg,.jpeg,.png" class="input">
                </div>
                <div>
                    <label class="eyebrow" for="additional_info">Additional Notes</label>
                    <input id="additional_info" name="additional_info" value="{{ old('additional_info') }}" class="input">
                </div>
            </div>

            <button type="submit" class="transmit mt-4"><span>Submit Dealership Application</span><x-storefront.liquid-icon name="out"/></button>
        </form>
    </x-storefront.correspondence>
@endsection
