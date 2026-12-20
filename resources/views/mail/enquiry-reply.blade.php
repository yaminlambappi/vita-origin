<x-mail::message>
Hi {{ $enquiry->name }},

{!! \App\Support\Markdown::render($reply->body) !!}

---

<small>In reply to your message "{{ $enquiry->subject }}" sent on {{ $enquiry->created_at->format('j M Y') }}.</small>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
