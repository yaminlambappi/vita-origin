@extends('layouts.base')
@section('title', 'Service categories')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Service categories']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Service categories</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('service-categories.create') }}">New category</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'category', 'name' => 'category', 'th' => 'Category'],
                    ['data' => 'services_count', 'name' => 'services_count', 'searchable' => false, 'orderable' => false, 'th' => 'Services'],
                    ['data' => 'status', 'name' => 'is_published', 'searchable' => false, 'th' => 'Status'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('service-categories.index')" id="service_categories_table" />
        </div>
    </div>
@endsection
