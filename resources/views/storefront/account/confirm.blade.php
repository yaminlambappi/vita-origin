@extends('storefront.layouts.app', ['private' => true])

@section('content')
    @if ($valid)
        <x-storefront.status-card heading="Sign in to your library" icon="user">
            <p class="mt-3 text-[15.5px] leading-7 text-muted">Continue as <strong class="text-ink">{{ $customer->email }}</strong>.</p>
            <form method="POST" action="{{ route('storefront.account.authenticate.submit', ['customer' => $customer->id, 'token' => $token]) }}" class="mt-8" data-loading-form>
                @csrf
                <button type="submit" class="btn-accent btn-lg w-full" data-loading-text="Signing in…">Continue to my library</button>
            </form>
        </x-storefront.status-card>
    @else
        <x-storefront.status-card heading="This link has expired" icon="clock" tone="muted"
            body="Sign-in links work once and expire after a short time. Request a new one to continue.">
            <a href="{{ route('storefront.account.login') }}" class="btn-accent btn-lg mt-8 w-full">Request a new link</a>
        </x-storefront.status-card>
    @endif
@endsection
