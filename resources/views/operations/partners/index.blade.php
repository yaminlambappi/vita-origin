@extends('layouts.base')
@section('title', 'Partners')
@php $breadcrumb = [['title' => 'Master data'], ['title' => 'Partners']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Suppliers & customers</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('partners.create') }}">New partner</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'partner', 'name' => 'name', 'th' => 'Partner'],
                    ['data' => 'type', 'name' => 'partner_type', 'th' => 'Type'],
                    ['data' => 'status', 'name' => 'is_active', 'searchable' => false, 'th' => 'Status'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('partners.index')" id="partners_table" />
        </div>
    </div>
@endsection
