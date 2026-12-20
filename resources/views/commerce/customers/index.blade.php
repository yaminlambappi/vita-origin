@extends('layouts.base')
@section('title', 'Customers')

@php
    $breadcrumb = [['title' => 'Sales'], ['title' => 'Customers']];
@endphp

@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <form method="GET" class="d-flex gap-3">
                <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
                    <option value="">All customers</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="blocked" @selected(request('status') === 'blocked')>Blocked</option>
                </select>
                <button class="btn btn-sm btn-light-primary">Filter</button>
            </form>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'email', 'name' => 'email', 'th' => 'Customer'],
                    ['data' => 'orders_count', 'name' => 'orders_count', 'searchable' => false, 'th' => 'Orders'],
                    ['data' => 'spent', 'name' => 'spent_cents', 'searchable' => false, 'th' => 'Spent'],
                    ['data' => 'status', 'name' => 'status', 'searchable' => false],
                    ['data' => 'last_purchase_at', 'name' => 'last_purchase_at', 'searchable' => false, 'th' => 'Last purchase'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('customers.index', request()->only('status'))" id="customers_table" />
        </div>
    </div>
@endsection
