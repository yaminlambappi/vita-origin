@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'inquiry')

@section('content')
    <x-storefront.correspondence title="Create Customer Account" eyebrow="Vita-Origin Direct Store" lead="Save your delivery address, view order history, download invoices, and reorder beverages in one click.">
        @if ($errors->any())
            <div class="notice-error mb-4" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('storefront.register.store') }}" class="brief-form">
            @csrf
            <h2 class="sheet-title">Customer Profile &amp; Delivery Details</h2>
            <div class="brief-grid">
                <div>
                    <label class="eyebrow" for="name">Full Name *</label>
                    <input id="name" name="name" value="{{ old('name') }}" required class="input" autocomplete="name">
                </div>
                <div>
                    <label class="eyebrow" for="email">Email Address *</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input" autocomplete="email">
                </div>
                <div>
                    <label class="eyebrow" for="phone">Phone Number *</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" required class="input" autocomplete="tel">
                </div>
            </div>

            <div class="brief-grid mt-3">
                <div>
                    <label class="eyebrow" for="city">City / District</label>
                    <input id="city" name="city" value="{{ old('city', 'Dhaka') }}" class="input">
                </div>
                <div>
                    <label class="eyebrow" for="password">Password (min 8 chars) *</label>
                    <input id="password" type="password" name="password" required minlength="8" class="input" autocomplete="new-password">
                </div>
                <div>
                    <label class="eyebrow" for="password_confirmation">Confirm Password *</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="input" autocomplete="new-password">
                </div>
            </div>

            <div class="brief-block mt-3">
                <label class="eyebrow" for="address">Default Delivery Address</label>
                <textarea id="address" name="address" rows="2" class="input" placeholder="House, road, neighbourhood, and city">{{ old('address') }}</textarea>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-top:1.25rem">
                <a href="{{ route('login') }}" class="text-link">Already have an account? Sign in →</a>
                <button type="submit" class="transmit"><span>Create Account</span><x-storefront.liquid-icon name="next"/></button>
            </div>
        </form>
    </x-storefront.correspondence>
@endsection
