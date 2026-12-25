@extends('layouts.base')
@section('title', 'Warehouse Transfers')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Warehouse Transfers']]; @endphp
@section('content')
    <x-alert />
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Multi-Step Warehouse Transfers (Requested → Approved → In Transit → Completed)</h3>
            <a href="{{ route('erp.stock.transfers') }}" class="btn btn-xs btn-primary">+ Request Transfer</a>
        </div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Transfer #</th><th>Item</th><th>Lot</th><th>Route</th><th>Qty</th><th>Status</th><th class="text-end">Workflow Action</th></tr></thead>
                <tbody>
                    @foreach ($transfers as $t)
                        <tr>
                            <td class="fw-bold">{{ $t->number }}</td>
                            <td>{{ $t->item?->name }}</td>
                            <td><code>{{ $t->lot?->lot_number ?: '—' }}</code></td>
                            <td>{{ $t->fromWarehouse?->code }} → {{ $t->toWarehouse?->code }}</td>
                            <td>{{ number_format((float) $t->quantity, 2) }}</td>
                            <td><span class="badge badge-light-primary">{{ $t->status }}</span></td>
                            <td class="text-end">
                                @if ($t->status === 'requested')
                                    <form method="POST" action="{{ route('erp.warehouse-transfers.approve', $t) }}" class="d-inline">@csrf<button class="btn btn-xs btn-light-info">Approve</button></form>
                                @endif
                                @if (in_array($t->status, ['requested', 'approved'], true))
                                    <form method="POST" action="{{ route('erp.warehouse-transfers.dispatch', $t) }}" class="d-inline">@csrf<button class="btn btn-xs btn-warning">Dispatch to Transit</button></form>
                                @endif
                                @if ($t->status === 'in_transit')
                                    <form method="POST" action="{{ route('erp.warehouse-transfers.receive', $t) }}" class="d-inline">@csrf<button class="btn btn-xs btn-success">Receive at Destination</button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-3">{{ $transfers->links() }}</div>
        </div>
    </div>
@endsection
