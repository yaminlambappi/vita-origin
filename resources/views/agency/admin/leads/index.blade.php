@extends('layouts.base')
@section('title', 'Project leads')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Project leads']]; @endphp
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
                <button class="btn btn-sm btn-light-primary">Filter</button>
            </form>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'name', 'name' => 'name', 'th' => 'Lead'],
                    ['data' => 'service_name', 'name' => 'service_name', 'th' => 'Service'],
                    ['data' => 'status', 'name' => 'status', 'searchable' => false],
                    ['data' => 'created_at', 'name' => 'created_at', 'searchable' => false, 'th' => 'Received'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('project-leads.index', request()->only('status'))" id="project_leads_table" />
        </div>
    </div>
@endsection
