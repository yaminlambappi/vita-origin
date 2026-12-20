@extends('layouts.base')
@section('title', 'Education')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Education']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Education</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('educations.create') }}">Add education</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'education', 'name' => 'education', 'th' => 'Education'],
                    ['data' => 'period', 'name' => 'period', 'th' => 'Period'],
                    ['data' => 'status', 'name' => 'is_published', 'searchable' => false, 'th' => 'Status'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('educations.index')" id="education_table" />
        </div>
    </div>
@endsection
