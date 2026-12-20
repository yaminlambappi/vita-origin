@extends('layouts.base')
@section('title', 'Newsletter subscribers')

@php
    $breadcrumb = [['title' => 'Engagement'], ['title' => 'Newsletter subscribers']];
@endphp

@section('actions')
    <a href="{{ route('newsletter-subscribers.export') }}" class="btn btn-sm btn-light-primary"><i class="fa-solid fa-file-csv me-1"></i> Export confirmed</a>
@endsection

@section('content')
    <div class="row g-5 mb-5">
        @foreach ($statuses as $value => $label)
            <div class="col-md-4">
                <div class="card"><div class="card-body py-4"><div class="text-muted fs-7">{{ $label }}</div><div class="fs-2 fw-bold">{{ number_format($counts[$value] ?? 0) }}</div></div></div>
            </div>
        @endforeach
    </div>
    <div class="card">
        <div class="card-header border-0 pt-6">
            <form method="GET" class="d-flex gap-3">
                <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
                    <option value="">All</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-light-primary">Filter</button>
            </form>
        </div>
        <div class="card-body">
            <p class="text-muted fs-7">Subscribers confirm by email (double opt-in). Deleting a subscriber permanently removes their data.</p>
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'email', 'name' => 'email'],
                    ['data' => 'status', 'name' => 'status', 'searchable' => false],
                    ['data' => 'source', 'name' => 'source', 'searchable' => false],
                    ['data' => 'created_at', 'name' => 'created_at', 'searchable' => false, 'th' => 'Signed up'],
                    ['data' => 'confirmed_at', 'name' => 'confirmed_at', 'searchable' => false, 'th' => 'Confirmed'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('newsletter-subscribers.index', request()->only('status'))" id="subscribers_table" />
        </div>
    </div>
@endsection
