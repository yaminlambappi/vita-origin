@extends('layouts.base')
@section('title', 'Stock balances')
@php $breadcrumb = [['title' => 'Inventory'], ['title' => 'Balances']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Stock balances</h2></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'item_label', 'name' => 'item_id', 'th' => 'Item'],
                    ['data' => 'lot_label', 'name' => 'lot_id', 'th' => 'Lot'],
                    ['data' => 'warehouse_label', 'name' => 'warehouse_id', 'th' => 'Warehouse'],
                    ['data' => 'stock_status', 'name' => 'stock_status', 'th' => 'Status'],
                    ['data' => 'on_hand_fmt', 'name' => 'on_hand', 'th' => 'On hand'],
                    ['data' => 'reserved_fmt', 'name' => 'reserved', 'th' => 'Reserved'],
                    ['data' => 'available_fmt', 'name' => 'on_hand', 'th' => 'Available'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('stock-balances.index')" id="stock_balances_table" />
        </div>
    </div>
@endsection
