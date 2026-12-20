@php($compact = $compact ?? false)
@php($fieldId = 'newsletter-email-' . ($source ?? 'site'))
<div class="newsletter">
    @if ($hideHeading ?? false)
        {{-- Heading rendered by the surrounding section. --}}
    @elseif (! $compact)
        <h2 class="section-title">{{ $integrations->newsletter_title }}</h2>
        <p class="lead mt-3">{{ $integrations->newsletter_body }}</p>
    @else
        <h2 class="newsletter-title">{{ $integrations->newsletter_title }}</h2>
        <p class="newsletter-body">{{ $integrations->newsletter_body }}</p>
    @endif

    @if (session('newsletter_status'))
        <p class="notice-success" role="status">
            <x-storefront.icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
            {{ session('newsletter_status') }}
        </p>
    @else
        <form action="{{ route('storefront.newsletter.subscribe') }}" method="POST" class="transmit-field" data-loading-form>
            @csrf
            <input type="hidden" name="source" value="{{ $source ?? 'website' }}">
            <div class="hidden" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <label for="{{ $fieldId }}" class="sr-only">Email address</label>
            <input id="{{ $fieldId }}" type="email" name="email" required autocomplete="email" placeholder="you@example.com" value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror>
            <button type="submit" data-loading-text="Subscribing…"><span data-button-label>Subscribe</span><i aria-hidden="true"></i></button>
        </form>
        @error('email')
            <p id="{{ $fieldId }}-error" class="field-error"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $message }}</p>
        @enderror
    @endif
</div>
