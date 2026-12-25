@extends('layouts.base')
@section('title', 'Shipments')
@php $breadcrumb = [['title' => '07 — Delivery Management'], ['title' => 'Shipments']]; @endphp
@section('content')
    <x-alert />
    <div class="card">
        <div class="card-header"><h3 class="card-title">Dispatched Shipments &amp; Delivery Assignments ({{ $shipments->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Shipment #</th><th>Order #</th><th>Customer</th><th>Warehouse</th><th>Driver / Zone</th><th>Delivery Status</th><th>Update Status &amp; POD</th></tr></thead>
                <tbody>
                    @forelse ($shipments as $s)
                        <tr>
                            <td class="fw-bold">{{ $s->number }}</td>
                            <td>{{ $s->salesOrder?->number }}</td>
                            <td>{{ $s->salesOrder?->customer?->name ?: $s->salesOrder?->customer_name }}</td>
                            <td>{{ $s->warehouse?->code }}</td>
                            <td>{{ $s->deliveryPersonnel?->name ?: 'Unassigned' }} · {{ $s->deliveryZone?->name ?: '—' }}</td>
                            <td><span class="badge badge-light-{{ $s->delivery_status === 'delivered' ? 'success' : ($s->delivery_status === 'delivery_failed' ? 'danger' : 'info') }}">{{ $s->delivery_status }}</span></td>
                            <td>
                                <form method="POST" action="{{ route('erp.shipments.status', $s) }}" class="d-flex gap-1 align-items-center">
                                    @csrf
                                    <select name="delivery_personnel_id" class="form-select form-select-sm" style="width:130px">
                                        <option value="">Assign Driver</option>
                                        @foreach ($personnel as $p)
                                            <option value="{{ $p->id }}" @selected($s->delivery_personnel_id == $p->id)>{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                    <select name="delivery_status" class="form-select form-select-sm" style="width:140px">
                                        @foreach (['dispatched', 'in_transit', 'out_for_delivery', 'delivered', 'delivery_failed', 'rescheduled', 'returned_to_warehouse'] as $st)
                                            <option value="{{ $st }}" @selected($s->delivery_status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="proof_of_delivery_notes" value="{{ $s->proof_of_delivery_notes }}" class="form-control form-control-sm" style="width:120px" placeholder="POD / Notes">
                                    <button type="submit" class="btn btn-xs btn-primary">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted text-center py-4">No shipments recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $shipments->links() }}</div>
        </div>
    </div>
@endsection
