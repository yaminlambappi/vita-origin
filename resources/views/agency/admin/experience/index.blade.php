@extends('layouts.base')
@section('title', 'Experience')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Experience']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Experience</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('work-experiences.create') }}">Add role</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'role', 'name' => 'role', 'th' => 'Role'],
                    ['data' => 'period', 'name' => 'started_on', 'searchable' => false, 'th' => 'When'],
                    ['data' => 'status', 'name' => 'is_published', 'searchable' => false, 'th' => 'Status'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('work-experiences.index')" id="experience_table" />
        </div>
    </div>
@endsection
