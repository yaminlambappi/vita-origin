@extends('layouts.base')
@section('title', 'Webhook event #' . $event->id)

@php
    $breadcrumb = [['title' => 'Sales'], ['title' => 'Webhook events', 'url' => route('webhook-events.index')], ['title' => '#' . $event->id]];
@endphp

@section('content')
    <x-alert />
    <div class="row g-5">
        <div class="col-xl-4">
            <div class="card mb-5">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5 text-muted fw-normal">Provider</dt><dd class="col-7">{{ ucfirst($event->provider) }}</dd>
                        <dt class="col-5 text-muted fw-normal">Event</dt><dd class="col-7">{{ $event->resource_name }}</dd>
                        <dt class="col-5 text-muted fw-normal">Sale ID</dt><dd class="col-7 text-break">{{ $event->external_id ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Status</dt><dd class="col-7">{!! $event->statusBadge() !!}</dd>
                        <dt class="col-5 text-muted fw-normal">Signature</dt><dd class="col-7">{{ $event->signature_status }}</dd>
                        <dt class="col-5 text-muted fw-normal">Attempts</dt><dd class="col-7">{{ $event->attempts }}</dd>
                        <dt class="col-5 text-muted fw-normal">Duplicates</dt><dd class="col-7">{{ $event->duplicate_count }}</dd>
                        <dt class="col-5 text-muted fw-normal">Received</dt><dd class="col-7">{{ $event->created_at->format('d M Y H:i:s') }}</dd>
                        <dt class="col-5 text-muted fw-normal">Processed</dt><dd class="col-7">{{ $event->processed_at?->format('d M Y H:i:s') ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">From IP</dt><dd class="col-7">{{ $event->ip_address }}</dd>
                        <dt class="col-5 text-muted fw-normal">Order</dt>
                        <dd class="col-7">@if ($event->order)<a href="{{ route('orders.show', $event->order) }}">{{ $event->order->reference }}</a>@else — @endif</dd>
                    </dl>
                </div>
            </div>
            @if ($event->error)
                <div class="alert alert-{{ $event->status === 'processed' ? 'warning' : 'danger' }}">{{ $event->error }}</div>
            @endif
            @if (! in_array($event->status, ['processed', 'ignored'], true))
                <form method="POST" action="{{ route('webhook-events.retry', $event) }}">
                    @csrf
                    <button class="btn btn-primary w-100" @disabled($event->status === 'rejected' && ! $canVerify)>
                        {{ $event->status === 'rejected' ? 'Verify with the Gumroad API and process' : 'Retry processing' }}
                    </button>
                    @if ($event->status === 'rejected' && ! $canVerify)
                        <div class="form-text">Set GUMROAD_ACCESS_TOKEN to verify rejected events against the Gumroad API.</div>
                    @endif
                </form>
            @endif
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Payload</h3></div>
                <div class="card-body">
                    <pre class="bg-light rounded p-4 fs-7 mb-0" style="max-height: 600px; overflow: auto">{{ json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            </div>
        </div>
    </div>
@endsection
