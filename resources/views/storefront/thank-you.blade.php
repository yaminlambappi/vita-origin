@extends('storefront.layouts.app')

@section('content')
    <x-storefront.status-card heading="Thank you for your purchase"
        body="Gumroad emails your receipt and download access as soon as payment completes. Once Gumroad confirms the payment to us, we'll email you a link to your Vita-Origin library.">
        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
            <a href="{{ route('storefront.account.login') }}" class="btn-accent">Open my library</a>
            <a href="{{ route('storefront.products.index') }}" class="btn-secondary">Continue browsing</a>
        </div>
        <p class="mt-8 text-sm text-muted">Didn't receive an email within a few minutes? Check your spam folder or <a href="{{ route('storefront.contact', ['type' => 'support']) }}" class="link">contact support</a>.</p>
    </x-storefront.status-card>
@endsection
