@extends('storefront.layouts.app', ['private' => true])

@section('content')
    <div class="container-page flex min-h-[70vh] items-center justify-center py-16 sm:py-20">
        <div class="w-full max-w-md">
            <div class="surface p-7 sm:p-9">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-storefront.icon name="user" class="h-6 w-6" /></span>
                <h1 class="display mt-6 text-3xl leading-tight">Your library</h1>
                <p class="mt-3 text-[15.5px] leading-7 text-muted">Enter the email address you used at checkout and we'll send you a secure, one-time sign-in link. No password needed.</p>

                @if (session('status'))
                    <div class="notice-success mt-6" role="status"><x-storefront.icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('storefront.account.send-link') }}" class="mt-7 space-y-4" data-loading-form>
                    @csrf
                    <div>
                        <label for="email" class="label">Email address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus class="input" placeholder="you@example.com" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')<p id="email-error" class="field-error"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn-accent btn-lg w-full" data-loading-text="Sending link…">Email me a sign-in link</button>
                </form>
            </div>

            <div class="mt-4 flex gap-3 rounded-card bg-white/60 p-5 text-sm text-muted ring-1 ring-line">
                <x-storefront.icon name="bolt" class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" />
                <p><span class="font-medium text-ink">Bought something just now?</span> Your Gumroad receipt email always includes your download link. Your Vita-Origin library becomes available as soon as Gumroad confirms the payment, usually within a minute.</p>
            </div>
        </div>
    </div>
@endsection
