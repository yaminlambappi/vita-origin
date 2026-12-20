<x-mail::message>
# Confirm your subscription

Please confirm that you'd like to receive product updates from {{ config('app.name') }}.

<x-mail::button :url="$confirmUrl">
Confirm subscription
</x-mail::button>

If you didn't sign up, ignore this email and you won't hear from us.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
