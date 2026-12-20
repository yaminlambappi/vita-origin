@extends('layouts.base')
@section('title', 'Products')

@php
    $breadcrumb = [['title' => 'Catalog'], ['title' => 'Products']];
@endphp

@section('actions')
    <a href="{{ route('products.create') }}" class="btn btn-sm btn-primary">New product</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <form method="GET" class="d-flex flex-wrap gap-3 align-items-center">
                <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\Product::statuses() as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="category" class="form-select form-select-sm w-auto" aria-label="Category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-light-primary">Filter</button>
                @if (request()->hasAny(['status', 'category']))
                    <a href="{{ route('products.index') }}" class="btn btn-sm btn-light">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'product', 'name' => 'product'],
                    ['data' => 'status', 'name' => 'status', 'searchable' => false],
                    ['data' => 'price', 'name' => 'price_cents', 'searchable' => false],
                    ['data' => 'gumroad', 'name' => 'gumroad', 'searchable' => false, 'orderable' => false],
                    ['data' => 'updated_at', 'name' => 'updated_at', 'searchable' => false],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('products.index', request()->only(['status', 'category']))" id="products_table" />
        </div>
    </div>
@endsection
