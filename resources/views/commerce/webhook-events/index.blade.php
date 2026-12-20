@extends('layouts.base')
@section('title', 'Webhook events')

@php
    $breadcrumb = [['title' => 'Sales'], ['title' => 'Webhook events']];
@endphp

@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <form method="GET" class="d-flex gap-3">
                <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-light-primary">Filter</button>
            </form>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'external_id', 'name' => 'external_id', 'th' => 'Sale ID'],
                    ['data' => 'resource_name', 'name' => 'resource_name', 'th' => 'Event'],
                    ['data' => 'status', 'name' => 'status', 'searchable' => false],
                    ['data' => 'signature_status', 'name' => 'signature_status', 'searchable' => false, 'th' => 'Signature'],
                    ['data' => 'attempts', 'name' => 'attempts', 'searchable' => false],
                    ['data' => 'created_at', 'name' => 'created_at', 'searchable' => false, 'th' => 'Received'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('webhook-events.index', request()->only('status'))" id="webhook_events_table" />
        </div>
    </div>
@endsection
