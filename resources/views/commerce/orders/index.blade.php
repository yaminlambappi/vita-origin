@extends('layouts.base')
@section('title', 'Orders')

@php
    $breadcrumb = [['title' => 'Sales'], ['title' => 'Orders']];
    $filters = request()->only(['status', 'product', 'from', 'to', 'test', 'attention']);
@endphp

@section('actions')
    <a href="{{ route('orders.export', $filters) }}" class="btn btn-sm btn-light-primary"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <form method="GET" class="d-flex flex-wrap gap-3 align-items-center">
                <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="product" class="form-select form-select-sm w-auto" aria-label="Product">
                    <option value="">All products</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected((string) request('product') === (string) $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm w-auto" aria-label="From">
                <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm w-auto" aria-label="To">
                <select name="test" class="form-select form-select-sm w-auto" aria-label="Test purchases">
                    <option value="">Exclude test purchases</option>
                    <option value="include" @selected(request('test') === 'include')>Include test purchases</option>
                    <option value="only" @selected(request('test') === 'only')>Only test purchases</option>
                </select>
                <label class="form-check form-check-sm">
                    <input type="checkbox" class="form-check-input" name="attention" value="1" @checked(request('attention'))>
                    <span class="form-check-label">Needs attention</span>
                </label>
                <button class="btn btn-sm btn-light-primary">Filter</button>
                @if (array_filter($filters))
                    <a href="{{ route('orders.index') }}" class="btn btn-sm btn-light">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'reference', 'name' => 'reference'],
                    ['data' => 'customer', 'name' => 'customer'],
                    ['data' => 'product_name', 'name' => 'product_name'],
                    ['data' => 'amount_cents', 'name' => 'amount_cents', 'searchable' => false, 'th' => 'Amount'],
                    ['data' => 'status', 'name' => 'status', 'searchable' => false],
                    ['data' => 'purchased_at', 'name' => 'purchased_at', 'searchable' => false, 'th' => 'Purchased'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('orders.index', $filters)" id="orders_table" />
        </div>
    </div>
@endsection
