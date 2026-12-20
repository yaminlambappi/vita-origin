<x-mail::message>
# New {{ strtolower(\App\Models\ContactEnquiry::TYPES[$enquiry->type] ?? 'enquiry') }}

**From:** {{ $enquiry->name }} &lt;{{ $enquiry->email }}&gt;<br>
@if ($enquiry->phone)
**Phone:** {{ $enquiry->phone }}<br>
@endif
@if ($enquiry->service_name)
**Service:** {{ $enquiry->service_name }}<br>
@endif
**Subject:** {{ $enquiry->subject }}<br>
@if ($enquiry->order_reference)
**Order reference:** {{ $enquiry->order_reference }}<br>
@endif

<x-mail::panel>
{{ $enquiry->message }}
</x-mail::panel>

<x-mail::button :url="route('enquiries.show', $enquiry)">
Open in admin
</x-mail::button>
</x-mail::message>
