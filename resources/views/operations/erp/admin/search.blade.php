@extends('layouts.base')
@section('title', 'Global ERP Search')
@php $breadcrumb = [['title' => '01 — Dashboard'], ['title' => 'Global Search']]; @endphp
@section('content')
    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">Search Results for "{{ $q }}"</h3></div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-4">
                    <h4 class="fs-6 text-primary">Sales Orders ({{ $orders->count() }})</h4>
                    <ul class="list-unstyled mb-0">
                        @forelse ($orders as $o)
                            <li class="mb-1"><a href="{{ route('erp.orders.show', $o) }}" class="fw-bold">{{ $o->number }}</a> — {{ $o->customer_name }} ({{ $o->status }})</li>
                        @empty
                            <li class="text-muted fs-8">No matching orders.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="col-md-4">
                    <h4 class="fs-6 text-info">Products &amp; Materials ({{ $items->count() }})</h4>
                    <ul class="list-unstyled mb-0">
                        @forelse ($items as $it)
                            <li class="mb-1"><a href="{{ route('erp.products.edit', $it) }}" class="fw-bold">{{ $it->sku }}</a> — {{ $it->name }}</li>
                        @empty
                            <li class="text-muted fs-8">No matching items.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="col-md-4">
                    <h4 class="fs-6 text-success">Batches / Lots ({{ $lots->count() }})</h4>
                    <ul class="list-unstyled mb-0">
                        @forelse ($lots as $l)
                            <li class="mb-1"><a href="{{ route('lots.show', $l) }}" class="fw-bold">{{ $l->lot_number }}</a> — {{ $l->item?->name }} ({{ $l->status }})</li>
                        @empty
                            <li class="text-muted fs-8">No matching lots.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
