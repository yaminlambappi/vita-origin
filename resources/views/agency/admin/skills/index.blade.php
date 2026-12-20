@extends('layouts.base')
@section('title', 'Skills')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Skills']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Skills</h2></div>
            <div class="card-toolbar"><a class="btn btn-primary" href="{{ route('portfolio-skills.create') }}">Add skill</a></div>
        </div>
        <div class="card-body">
            @php
                $columns = [
                    ['data' => 'id', 'name' => 'id', 'visible' => false, 'searchable' => false],
                    ['data' => 'skill', 'name' => 'skill', 'th' => 'Skill'],
                    ['data' => 'proficiency_label', 'name' => 'proficiency_label', 'th' => 'Label'],
                    ['data' => 'status', 'name' => 'is_visible', 'searchable' => false, 'th' => 'Visibility'],
                    ['data' => 'sort_order', 'name' => 'sort_order', 'searchable' => false, 'th' => 'Order'],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('portfolio-skills.index')" id="skills_table" />
        </div>
    </div>
@endsection
