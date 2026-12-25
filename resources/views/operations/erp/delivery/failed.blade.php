@extends('layouts.base')
@section('title', 'Failed Deliveries')
@php $breadcrumb = [['title' => '07 — Delivery Management'], ['title' => 'Failed Deliveries']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Failed Deliveries &amp; Return-to-Warehouse Queue ({{ $shipments->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Shipment #</th><th>Order #</th><th>Customer</th><th>Driver</th><th>Status</th><th>Reason</th></tr></thead>
                <tbody>
                    @forelse ($shipments as $s)
                        <tr>
                            <td class="fw-bold">{{ $s->number }}</td>
                            <td>{{ $s->salesOrder?->number }}</td>
                            <td>{{ $s->salesOrder?->customer?->name ?: $s->salesOrder?->customer_name }}</td>
                            <td>{{ $s->deliveryPersonnel?->name ?: '—' }}</td>
                            <td><span class="badge badge-light-danger">{{ $s->delivery_status }}</span></td>
                            <td>{{ $s->failure_reason ?: $s->proof_of_delivery_notes ?: 'Customer unavailable' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-4">No failed deliveries.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $shipments->links() }}</div>
        </div>
    </div>
@endsection
