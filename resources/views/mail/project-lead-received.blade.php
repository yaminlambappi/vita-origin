<x-mail::message>
# New project inquiry

**{{ $lead->name }}** @if ($lead->company) ({{ $lead->company }}) @endif
{{ $lead->email }}
@if ($lead->phone)
Phone: {{ $lead->phone }}
@endif
@if ($lead->source_page)
From: {{ $lead->source_page }}
@endif

@if ($lead->service_name)
Service: {{ $lead->service_name }}
@endif
@if ($lead->offer_name)
Offer: {{ $lead->offer_name }}
@endif
@if ($lead->budget)
Budget: {{ \App\Models\ProjectLead::BUDGETS[$lead->budget] ?? $lead->budget }}
@endif
@if ($lead->timeline)
Timeline: {{ \App\Models\ProjectLead::TIMELINES[$lead->timeline] ?? $lead->timeline }}
@endif
@if ($lead->deadline)
Deadline: {{ $lead->deadline }}
@endif
@if ($lead->reference_url)
Reference: {{ $lead->reference_url }}
@endif

{{ $lead->description }}

<x-mail::button :url="route('project-leads.show', $lead)">
Open in admin
</x-mail::button>
</x-mail::message>
