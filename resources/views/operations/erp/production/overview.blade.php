@extends('layouts.base')
@section('title', 'Production Overview')
@php $breadcrumb = [['title' => '06 — Production Management'], ['title' => 'Production Overview']]; @endphp
@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Active Production Orders</div><div class="fs-3 fw-bold text-primary">{{ $activeOrders }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Completed Runs</div><div class="fs-3 fw-bold text-success">{{ $completedOrders }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Batches in Quarantine</div><div class="fs-3 fw-bold text-warning">{{ $quarantineLots }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Good Output / Rejects</div><div class="fs-4 fw-bold text-info">{{ number_format($totalOutput, 0) }} / {{ number_format($totalReject, 0) }}</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Recent Beverage Production Orders</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Order #</th><th>Batch #</th><th>Product</th><th>Recipe</th><th>Planned</th><th>Completed</th><th>Scrap</th><th>Cost</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($recentOrders as $wo)
                        <tr>
                            <td class="fw-bold">{{ $wo->number }}</td>
                            <td><code>{{ $wo->batch_number ?: '—' }}</code></td>
                            <td>{{ $wo->outputItem?->name }}</td>
                            <td>{{ $wo->recipeVersion?->recipe?->code }}</td>
                            <td>{{ number_format((float) $wo->planned_qty, 2) }}</td>
                            <td>{{ number_format((float) $wo->completed_qty, 2) }}</td>
                            <td>{{ number_format((float) $wo->scrap_qty, 2) }}</td>
                            <td>BDT {{ number_format((float) $wo->total_production_cost, 2) }}</td>
                            <td><span class="badge badge-light-primary">{{ $wo->status }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
