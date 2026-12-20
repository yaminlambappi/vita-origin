@extends('layouts.base')
@section('title', 'Items')
@php $breadcrumb = [['title' => 'Master data'], ['title' => 'Items']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Items / SKUs</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('items.create') }}">New item</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'item', 'name' => 'name', 'th' => 'Item'],
                    ['data' => 'type', 'name' => 'item_type', 'th' => 'Type'],
                    ['data' => 'uom', 'name' => 'base_uom_id', 'searchable' => false, 'th' => 'UOM'],
                    ['data' => 'status', 'name' => 'is_active', 'searchable' => false, 'th' => 'Status'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('items.index')" id="items_table" />
        </div>
    </div>
@endsection
