@extends('layouts.base')
@section('title', 'Purchase orders')
@php $breadcrumb = [['title' => 'Procurement'], ['title' => 'Purchase orders']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Purchase orders</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('purchase-orders.create') }}">New purchase order</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'document', 'name' => 'number', 'th' => 'Number'],
                    ['data' => 'supplier_name', 'name' => 'supplier_id', 'th' => 'Supplier'],
                    ['data' => 'status_badge', 'name' => 'status', 'th' => 'Status'],
                    ['data' => 'ordered', 'name' => 'order_date', 'th' => 'Order date'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('purchase-orders.index')" id="po_table" />
        </div>
    </div>
@endsection
