<x-mail::message>
# Sign in to your library

Hi {{ $customer->displayName() }},

Use the button below to sign in and access your purchases.

<x-mail::button :url="$url">
Sign in to {{ config('app.name') }}
</x-mail::button>

This link works once and expires in {{ $minutes }} minutes. If you didn't request it, you can safely ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
