@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'inquiry')

@section('content')
    <x-storefront.correspondence title="Activate Wholesale Dealer Account" eyebrow="Vita-Origin Commercial Partner" lead="Set your account password to access wholesale pricing, bulk case ordering, and commercial credit terms.">
        @if ($errors->any())
            <div class="notice-error mb-4" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="receipt-plate mb-6">
            <p class="eyebrow">Approved {{ ucfirst($partner->partner_type) }} Profile: {{ $partner->code }}</p>
            <h2 class="chapter-title">{{ $partner->name }}</h2>
            <p><strong>Territory:</strong> {{ $partner->territory ?: 'Bangladesh' }} · <strong>Credit Limit:</strong> BDT {{ number_format((float) $partner->credit_limit, 2) }} · <strong>Terms:</strong> {{ $partner->payment_terms ?: 'Net 15' }}</p>
        </div>

        <form method="POST" action="{{ route('storefront.dealer.activate.store', $token) }}" class="brief-form">
            @csrf
            <h2 class="sheet-title">Set Your Portal Password</h2>
            <div class="brief-grid">
                <div>
                    <label class="eyebrow">Authorized Email</label>
                    <input type="email" value="{{ $partner->email }}" disabled class="input">
                </div>
                <div>
                    <label class="eyebrow" for="password">New Password (min 8 chars) *</label>
                    <input id="password" type="password" name="password" required minlength="8" class="input" autocomplete="new-password">
                </div>
                <div>
                    <label class="eyebrow" for="password_confirmation">Confirm Password *</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="input" autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="transmit mt-4"><span>Activate Account &amp; Enter Dealer Portal</span><x-storefront.liquid-icon name="out"/></button>
        </form>
    </x-storefront.correspondence>
@endsection
