@extends('layouts.base')
@section('title', 'Offers')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Offers']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h2 class="mb-0">Offers</h2></div>
            <div class="card-toolbar"><a href="{{ route('offers.create') }}" class="btn btn-primary">Add offer</a></div>
        </div>
        <div class="card-body">
            @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
            @php
                $columns = [
                    ['data' => 'sort_order', 'name' => 'sort_order', 'visible' => false, 'searchable' => false],
                    ['data' => 'offer', 'name' => 'title', 'th' => 'Offer'],
                    ['data' => 'packages', 'name' => 'tiers_count', 'th' => 'Packages', 'searchable' => false, 'orderable' => false],
                    ['data' => 'sort_order', 'name' => 'sort_order', 'th' => 'Order', 'searchable' => false],
                    ['data' => 'status', 'name' => 'is_published', 'th' => 'Status', 'searchable' => false],
                    ['data' => 'action', 'name' => 'action'],
                ];
            @endphp
            <x-datatable :columns="$columns" :url="route('offers.index')" id="offers_table" order="asc" />
        </div>
    </div>
@endsection
