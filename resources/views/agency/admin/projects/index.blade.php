@extends('layouts.base')
@section('title', 'Projects')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Projects']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Portfolio projects</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('portfolio-projects.create') }}">New project</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'project', 'name' => 'project', 'th' => 'Project'],
                    ['data' => 'status', 'name' => 'is_published', 'searchable' => false, 'th' => 'Status'],
                    ['data' => 'sort_order', 'name' => 'sort_order', 'searchable' => false, 'th' => 'Order'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('portfolio-projects.index')" id="projects_table" />
        </div>
    </div>
@endsection
