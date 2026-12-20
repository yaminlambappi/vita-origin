@extends('layouts.base')
@section('title', 'Studio Studies')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Studio Studies']]; @endphp

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Studio Studies</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('studio-studies.create') }}">New study</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'sort_order', 'name' => 'sort_order', 'searchable' => false, 'th' => 'Order'],
                    ['data' => 'study', 'name' => 'study', 'th' => 'Study'],
                    ['data' => 'status', 'name' => 'is_published', 'searchable' => false, 'th' => 'Status'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('studio-studies.index')" id="studio_studies_table" order="asc" />
        </div>
    </div>
@endsection
