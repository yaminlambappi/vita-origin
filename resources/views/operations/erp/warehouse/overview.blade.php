@extends('layouts.base')
@section('title', 'Warehouse Overview')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Warehouse Overview']]; @endphp
@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Active Warehouses</div><div class="fs-3 fw-bold text-primary">{{ $warehouses->count() }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Raw Materials &amp; Packaging</div><div class="fs-3 fw-bold text-info">{{ $rawMaterialsCount }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Approved Suppliers</div><div class="fs-3 fw-bold text-success">{{ $suppliersCount }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Dealers &amp; Distributors</div><div class="fs-3 fw-bold text-warning">{{ $dealersCount + $distributorsCount }}</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Warehouses &amp; Storage Capacity Summary</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Code</th><th>Warehouse Name</th><th>Type</th><th>Site</th><th>Bins</th><th>Total Units On Hand</th></tr></thead>
                <tbody>
                    @foreach ($warehouses as $w)
                        <tr>
                            <td><code>{{ $w->code }}</code></td>
                            <td class="fw-bold">{{ $w->name }}</td>
                            <td><span class="badge badge-light-info">{{ $w->warehouse_type ?? 'general' }}</span></td>
                            <td>{{ $w->site?->name }}</td>
                            <td>{{ $w->bins->count() }}</td>
                            <td>{{ number_format((float) $w->balances->sum('on_hand'), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
