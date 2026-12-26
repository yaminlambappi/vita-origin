@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'account')

@section('content')
    <section class="commerce-shell editorial-section" aria-labelledby="register-page-title">
        <span class="editorial-bg-word" aria-hidden="true">ACCOUNT</span>
        <div class="container-page commerce-container">
            <header class="commerce-page-header">
                <div>
                    <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Vita-Origin Direct Store</p>
                    <h1 id="register-page-title">Create customer <em>account.</em></h1>
                    <p class="commerce-subtitle">Save your delivery address, view order history, and reorder beverages in one click.</p>
                </div>
                <div class="commerce-header-actions">
                    <a href="{{ route('storefront.cart') }}" class="pill pill-sm pill-ghost">← Back to Cart</a>
                </div>
            </header>

            @if ($errors->any())
                <div class="notice-error mb-4" role="alert">{{ $errors->first() }}</div>
            @endif

            <div class="checkout-panel">
                <form method="POST" action="{{ route('storefront.register.store') }}" class="brief-form">
                    @csrf
                    <h2 class="checkout-panel-title"><span>01</span> Customer Profile &amp; Delivery Details</h2>
                    <div class="checkout-grid-3">
                        <div>
                            <label class="checkout-label" for="name">Full Name *</label>
                            <input id="name" name="name" value="{{ old('name') }}" required class="input" autocomplete="name">
                        </div>
                        <div>
                            <label class="checkout-label" for="email">Email Address *</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input" autocomplete="email">
                        </div>
                        <div>
                            <label class="checkout-label" for="phone">Phone Number *</label>
                            <input id="phone" name="phone" value="{{ old('phone') }}" required class="input" autocomplete="tel">
                        </div>
                    </div>

                    <div class="checkout-grid-3 mt-3">
                        <div>
                            <label class="checkout-label" for="city">City / District</label>
                            <input id="city" name="city" value="{{ old('city', 'Dhaka') }}" class="input">
                        </div>
                        <div>
                            <label class="checkout-label" for="password">Password (min 8 chars) *</label>
                            <input id="password" type="password" name="password" required minlength="8" class="input" autocomplete="new-password">
                        </div>
                        <div>
                            <label class="checkout-label" for="password_confirmation">Confirm Password *</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="input" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="mt-3">
                        <label class="checkout-label" for="address">Default Delivery Address</label>
                        <textarea id="address" name="address" rows="2" class="input" placeholder="House, road, neighbourhood, and city">{{ old('address') }}</textarea>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-top:1.25rem">
                        <a href="{{ route('login') }}" class="text-link">Already have an account? Sign in →</a>
                        <button type="submit" class="transmit"><span>Create Account</span><x-storefront.liquid-icon name="next"/></button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
