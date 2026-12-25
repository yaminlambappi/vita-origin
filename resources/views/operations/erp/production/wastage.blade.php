@extends('layouts.base')
@section('title', 'Wastage & Rejection')
@php $breadcrumb = [['title' => '06 — Production Management'], ['title' => 'Wastage & Rejection']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Batch Yield, Wastage &amp; Rejection Analysis</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Work Order #</th><th>Batch #</th><th>Product</th><th>Expected Output</th><th>Actual Good Output</th><th>Rejected / Wastage</th><th>Yield %</th><th>Wastage Cost (BDT)</th></tr></thead>
                <tbody>
                    @forelse ($orders as $wo)
                        @php
                            $yield = (float) $wo->planned_qty > 0 ? round(((float) $wo->completed_qty / (float) $wo->planned_qty) * 100, 1) : 0;
                            $wasteCost = round((float) $wo->scrap_qty * (float) ($wo->unit_production_cost ?: ($wo->outputItem?->cost_price ?? 0)), 2);
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $wo->number }}</td>
                            <td><code>{{ $wo->batch_number ?: '—' }}</code></td>
                            <td>{{ $wo->outputItem?->name }}</td>
                            <td>{{ number_format((float) $wo->planned_qty, 2) }}</td>
                            <td>{{ number_format((float) $wo->completed_qty, 2) }}</td>
                            <td class="text-danger fw-bold">{{ number_format((float) $wo->scrap_qty, 2) }}</td>
                            <td><span class="badge badge-light-{{ $yield >= 95 ? 'success' : 'warning' }}">{{ $yield }}%</span></td>
                            <td>BDT {{ number_format($wasteCost, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted text-center py-4">No completed batches yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
