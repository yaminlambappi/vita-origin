@extends('layouts.base')
@section('title', 'Lots')
@php $breadcrumb = [['title' => 'Inventory'], ['title' => 'Lots']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6"><div class="card-title"><h2 class="mb-0">Lots</h2></div></div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'lot', 'name' => 'lot_number', 'th' => 'Lot'],
                    ['data' => 'item_label', 'name' => 'item_id', 'th' => 'Item'],
                    ['data' => 'status_badge', 'name' => 'status', 'th' => 'Status'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('lots.index')" id="lots_table" />
        </div>
    </div>
@endsection
