@extends('layouts.base')
@section('title', 'Enquiries')

@php
    $breadcrumb = [['title' => 'Engagement'], ['title' => 'Enquiries']];
@endphp

@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <form method="GET" class="d-flex gap-3">
                <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
                    <option value="">All except spam</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="type" class="form-select form-select-sm w-auto" aria-label="Type">
                    <option value="">All types</option>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-light-primary">Filter</button>
            </form>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'subject', 'name' => 'subject'],
                    ['data' => 'type', 'name' => 'type', 'searchable' => false],
                    ['data' => 'status', 'name' => 'status', 'searchable' => false],
                    ['data' => 'created_at', 'name' => 'created_at', 'searchable' => false, 'th' => 'Received'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('enquiries.index', request()->only(['status', 'type']))" id="enquiries_table" />
        </div>
    </div>
@endsection
