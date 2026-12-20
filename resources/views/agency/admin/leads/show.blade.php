@extends('layouts.base')
@section('title', $lead->name)
@php $breadcrumb = [['title' => 'Project leads', 'url' => route('project-leads.index')], ['title' => $lead->name]]; @endphp
@section('content')
    <div class="col-lg-8"><x-alert /><div class="card"><div class="card-body">
        <p><strong>{{ $lead->name }}</strong> · {{ $lead->email }} @if($lead->company)· {{ $lead->company }}@endif</p>
        <p class="text-muted">{{ $lead->service_name }} · {{ \App\Models\ProjectLead::BUDGETS[$lead->budget] ?? 'Budget not given' }} · {{ \App\Models\ProjectLead::TIMELINES[$lead->timeline] ?? 'Timeline not given' }}
            @if ($lead->offer_name) · Offer {{ $lead->offer_name }} @endif
            @if ($lead->deadline) · Deadline {{ $lead->deadline }} @endif
            @if ($lead->reference_url) · Reference {{ $lead->reference_url }} @endif
        </p>
        <p class="whitespace-pre-line">{{ $lead->description }}</p>
        <form method="POST" action="{{ route('project-leads.update', $lead) }}" class="mt-6">@csrf @method('PUT')
            <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="status">@foreach (\App\Models\ProjectLead::STATUSES as $value => $label)<option value="{{ $value }}" @selected($lead->status === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label">Internal notes</label><textarea class="form-control" name="notes" rows="5">{{ old('notes', $lead->notes) }}</textarea></div>
            <button class="btn btn-primary">Save</button>
        </form>
    </div></div></div>
@endsection
