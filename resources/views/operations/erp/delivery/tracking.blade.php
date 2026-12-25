@extends('layouts.base')
@section('title', 'Delivery Tracking')
@php $breadcrumb = [['title' => '07 — Delivery Management'], ['title' => 'Delivery Tracking']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Active In-Transit &amp; Out-for-Delivery Shipments ({{ $shipments->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Shipment #</th><th>Order #</th><th>Customer</th><th>Driver</th><th>Zone</th><th>Status</th><th>Dispatched At</th></tr></thead>
                <tbody>
                    @forelse ($shipments as $s)
                        <tr>
                            <td class="fw-bold">{{ $s->number }}</td>
                            <td>{{ $s->salesOrder?->number }}</td>
                            <td>{{ $s->salesOrder?->customer?->name ?: $s->salesOrder?->customer_name }}</td>
                            <td>{{ $s->deliveryPersonnel?->name ?: '—' }}</td>
                            <td>{{ $s->deliveryZone?->name ?: '—' }}</td>
                            <td><span class="badge badge-light-info">{{ $s->delivery_status }}</span></td>
                            <td>{{ $s->dispatched_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted text-center py-4">No shipments currently in transit.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $shipments->links() }}</div>
        </div>
    </div>
@endsection
