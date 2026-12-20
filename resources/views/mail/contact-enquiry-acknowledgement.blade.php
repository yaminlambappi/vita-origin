<x-mail::message>
# Thanks, {{ $enquiry->name }}

We've received your message and will reply to this address{{ ($time = app(\App\Settings\GeneralSettings::class)->support_response_time) ? ' ' . $time : ' as soon as we can' }}.

<x-mail::panel>
**{{ $enquiry->subject }}**

{{ \Illuminate\Support\Str::limit($enquiry->message, 600) }}
</x-mail::panel>

If you need to add anything, simply reply to this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
