@extends('layouts.base')
@section('title', 'Services')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Services']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Services</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('services.create') }}">New service</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'service', 'name' => 'service', 'th' => 'Service'],
                    ['data' => 'status', 'name' => 'is_published', 'searchable' => false, 'th' => 'Status'],
                    ['data' => 'sort_order', 'name' => 'sort_order', 'searchable' => false, 'th' => 'Order'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('services.index')" id="services_table" />
        </div>
    </div>
@endsection
