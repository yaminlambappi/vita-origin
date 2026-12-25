@extends('layouts.base')
@section('title', 'Production Costs')
@php $breadcrumb = [['title' => '08 — Finance & Expenses'], ['title' => 'Production Costs']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Batch Manufacturing &amp; Unit Cost Breakdown ({{ $workOrders->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Work Order #</th><th>Batch #</th><th>Product</th><th>Completed Qty</th><th>Raw Material Cost</th><th>Packaging Cost</th><th>Overhead</th><th>Total Batch Cost</th><th>Unit Cost</th></tr></thead>
                <tbody>
                    @foreach ($workOrders as $wo)
                        <tr>
                            <td class="fw-bold">{{ $wo->number }}</td>
                            <td><code>{{ $wo->batch_number ?: '—' }}</code></td>
                            <td>{{ $wo->outputItem?->name }}</td>
                            <td>{{ number_format((float) $wo->completed_qty, 2) }}</td>
                            <td>BDT {{ number_format((float) $wo->material_cost, 2) }}</td>
                            <td>BDT {{ number_format((float) $wo->packaging_cost, 2) }}</td>
                            <td>BDT {{ number_format((float) $wo->overhead_cost, 2) }}</td>
                            <td class="fw-bold">BDT {{ number_format((float) $wo->total_production_cost, 2) }}</td>
                            <td>BDT {{ number_format((float) $wo->unit_production_cost, 4) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-3">{{ $workOrders->links() }}</div>
        </div>
    </div>
@endsection
